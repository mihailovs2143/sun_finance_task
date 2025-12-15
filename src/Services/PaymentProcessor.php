<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Loan;
use App\Models\Payment;
use App\Models\PaymentOrder;
use App\Repository\LoanRepository;
use App\Repository\PaymentRepository;
use App\Repository\PaymentOrderRepository;
use App\Repository\CustomerRepository;
use App\Validators\PaymentValidator;
use Psr\Log\LoggerInterface;
use Exception;

class PaymentProcessor
{
    private PaymentRepository $paymentRepo;
    private LoanRepository $loanRepo;
    private PaymentOrderRepository $paymentOrderRepo;
    private CustomerRepository $customerRepo;
    private PaymentValidator $validator;
    private LoggerInterface $logger;
    private NotificationService $notificationService;

    public function __construct(
        PaymentRepository $paymentRepo,
        LoanRepository $loanRepo,
        PaymentOrderRepository $paymentOrderRepo,
        CustomerRepository $customerRepo,
        PaymentValidator $validator,
        LoggerInterface $logger,
        NotificationService $notificationService
    ) {
        $this->paymentRepo = $paymentRepo;
        $this->loanRepo = $loanRepo;
        $this->paymentOrderRepo = $paymentOrderRepo;
        $this->customerRepo = $customerRepo;
        $this->validator = $validator;
        $this->logger = $logger;
        $this->notificationService = $notificationService;
    }

    /**
     * @param Payment $payment
     * @return array{success: bool, message: string, payment: Payment|null, exitCode: int}
     */
    public function process(Payment $payment): array
    {
        try {
            // Check for duplicates
            $isDuplicate = $this->paymentRepo->existsByReference(
                $payment->getPaymentReference(),
                $payment->getRefId()
            );

            if ($isDuplicate) {
                $this->logger->warning('Duplicate payment detected', [
                    'payment_reference' => $payment->getPaymentReference(),
                    'ref_id' => $payment->getRefId(),
                ]);

                return [
                    'success' => false,
                    'message' => 'Duplicate payment reference or refId',
                    'payment' => null,
                    'exitCode' => PaymentValidator::EXIT_CODE_DUPLICATE,
                ];
            }

            // Extract loan reference from description
            $loanReference = $this->validator->extractLoanReference($payment->getDescription());
            
            if ($loanReference === null) {
                $this->logger->warning('No loan reference found in payment description', [
                    'description' => $payment->getDescription(),
                ]);

                $payment->markAsFailed();
                $this->paymentRepo->save($payment);

                return [
                    'success' => false,
                    'message' => 'No valid loan reference found in description',
                    'payment' => $payment,
                    'exitCode' => PaymentValidator::EXIT_CODE_SUCCESS,
                ];
            }

            $payment->setLoanReference($loanReference);

            // Find the loan BEFORE saving payment
            $loan = $this->loanRepo->findByReference($loanReference);

            if ($loan === null) {
                $this->logger->warning('Loan not found', ['loan_reference' => $loanReference]);

                return [
                    'success' => false,
                    'message' => "Loan {$loanReference} not found",
                    'payment' => null,
                    'exitCode' => PaymentValidator::EXIT_CODE_SUCCESS,
                ];
            }

            // Save payment after loan validation
            $payment = $this->paymentRepo->save($payment);

            // Assign payment to loan
            $this->assignPaymentToLoan($payment, $loan);

            $this->logger->info('Payment processed successfully', [
                'payment_id' => $payment->getId(),
                'loan_reference' => $loanReference,
                'amount' => $payment->getAmount(),
            ]);

            $customer = $this->customerRepo->findById($loan->getCustomerId());
            if ($customer) {
                $this->notificationService->sendPaymentReceived($customer, $payment, $loan);
            }

            return [
                'success' => true,
                'message' => 'Payment processed successfully',
                'payment' => $payment,
                'exitCode' => PaymentValidator::EXIT_CODE_SUCCESS,
            ];

        } catch (Exception $e) {
            $this->logger->error('Payment processing failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Payment processing failed: ' . $e->getMessage(),
                'payment' => null,
                'exitCode' => PaymentValidator::EXIT_CODE_SUCCESS,
            ];
        }
    }

    /**
     * Assign payment to loan based on business rules
     *
     * @param Payment $payment
     * @param Loan $loan
     * @return void
     */
    private function assignPaymentToLoan(Payment $payment, Loan $loan): void
    {
        $paymentAmount = $payment->getAmount();
        $remainingLoanAmount = $loan->getRemainingAmount();

        $comparison = (float)$paymentAmount <=> (float)$remainingLoanAmount;

        if ($comparison === 0) {
            // Payment amount equals loan amount - perfect match
            $this->handleExactMatch($payment, $loan);
        } elseif ($comparison > 0) {
            // Payment amount is greater - overpayment
            $this->handleOverpayment($payment, $loan, $paymentAmount, $remainingLoanAmount);
        } else {
            // Payment amount is less - underpayment
            $this->handleUnderpayment($payment, $loan, $paymentAmount);
        }
    }

    /**
     * @param Payment $payment
     * @param Loan $loan
     * @return void
     */
    private function handleExactMatch(Payment $payment, Loan $loan): void
    {
        // Mark loan as paid
        $loan->addPayment($payment->getAmount());
        $loan->markAsPaid();
        $this->loanRepo->save($loan);

        // Mark payment as assigned
        $payment->markAsAssigned();
        $this->paymentRepo->save($payment);

        $this->logger->info('Exact payment match', [
            'payment_id' => $payment->getId(),
            'loan_reference' => $loan->getReference(),
            'amount' => $payment->getAmount(),
        ]);

        $customer = $this->customerRepo->findById($loan->getCustomerId());
        if ($customer) {
            $this->notificationService->sendLoanFullyPaid($customer, $loan);
        }
    }

    /**
     * @param Payment $payment
     * @param Loan $loan
     * @param string $paymentAmount
     * @param string $remainingAmount
     * @return void
     */
    private function handleOverpayment(
        Payment $payment,
        Loan $loan,
        string $paymentAmount,
        string $remainingAmount
    ): void {
        $result = (float)$paymentAmount - (float)$remainingAmount;
        $overpayment = number_format($result, 2, '.', '');

        // Mark loan as paid
        $loan->addPayment($remainingAmount);
        $loan->markAsPaid();
        $this->loanRepo->save($loan);

        // Mark payment as partially assigned
        $payment->markAsPartiallyAssigned();
        $this->paymentRepo->save($payment);

        // Create refund payment order
        $paymentOrder = new PaymentOrder(
            $payment->getId(),
            $loan->getCustomerId(),
            $loan->getReference(),
            $overpayment,
            PaymentOrder::TYPE_REFUND,
            PaymentOrder::STATE_PENDING
        );

        $this->paymentOrderRepo->save($paymentOrder);

        $this->logger->info('Overpayment processed', [
            'payment_id' => $payment->getId(),
            'loan_reference' => $loan->getReference(),
            'payment_amount' => $paymentAmount,
            'loan_amount' => $remainingAmount,
            'overpayment' => $overpayment,
            'refund_id' => $paymentOrder->getId(),
        ]);

        $customer = $this->customerRepo->findById($loan->getCustomerId());
        if ($customer) {
            $this->notificationService->sendLoanFullyPaid($customer, $loan);
            $this->notificationService->sendRefundCreated($customer, $paymentOrder);
        }
    }

    /**
     * @param Payment $payment
     * @param Loan $loan
     * @param string $paymentAmount
     * @return void
     */
    private function handleUnderpayment(Payment $payment, Loan $loan, string $paymentAmount): void
    {
        // Add payment to loan
        $loan->addPayment($paymentAmount);
        $this->loanRepo->save($loan);

        // Mark payment as assigned
        $payment->markAsAssigned();
        $this->paymentRepo->save($payment);

        $this->logger->info('Partial payment processed', [
            'payment_id' => $payment->getId(),
            'loan_reference' => $loan->getReference(),
            'payment_amount' => $paymentAmount,
            'remaining_amount' => $loan->getRemainingAmount(),
        ]);
    }

    /**
     * @return Payment[]
     */
    public function getFailedPayments(): array
    {
        return $this->paymentRepo->findFailed();
    }
}
