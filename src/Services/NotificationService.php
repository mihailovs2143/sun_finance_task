<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Customer;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\PaymentOrder;
use Psr\Log\LoggerInterface;

class NotificationService
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function sendPaymentReceived(Customer $customer, Payment $payment, Loan $loan): void
    {
        $message = sprintf(
            'Payment received: %s for loan %s',
            $payment->getAmount(),
            $loan->getReference()
        );

        $this->logger->info('Notification: Payment received', [
            'customer_id' => $customer->getId(),
            'customer_email' => $customer->getEmail(),
            'customer_phone' => $customer->getPhone(),
            'payment_id' => $payment->getId(),
            'amount' => $payment->getAmount(),
            'loan_reference' => $loan->getReference(),
            'message' => $message,
        ]);
    }

    public function sendLoanFullyPaid(Customer $customer, Loan $loan): void
    {
        $message = sprintf(
            'Congratulations! Loan %s fully paid. Amount: %s',
            $loan->getReference(),
            $loan->getAmountToPay()
        );

        $this->logger->info('Notification: Loan fully paid', [
            'customer_id' => $customer->getId(),
            'customer_email' => $customer->getEmail(),
            'customer_phone' => $customer->getPhone(),
            'loan_id' => $loan->getId(),
            'loan_reference' => $loan->getReference(),
            'message' => $message,
        ]);
    }

    public function sendRefundCreated(Customer $customer, PaymentOrder $paymentOrder): void
    {
        $message = sprintf(
            'Refund created: %s for loan %s',
            $paymentOrder->getAmount(),
            $paymentOrder->getLoanReference()
        );

        $this->logger->info('Notification: Refund created', [
            'customer_id' => $customer->getId(),
            'customer_email' => $customer->getEmail(),
            'customer_phone' => $customer->getPhone(),
            'payment_order_id' => $paymentOrder->getId(),
            'amount' => $paymentOrder->getAmount(),
            'message' => $message,
        ]);
    }

    public function sendFailedPaymentsReport(array $failedPayments): void
    {
        $count = count($failedPayments);
        $this->logger->warning('Failed payments report', [
            'recipient' => 'support@example.com',
            'failed_count' => $count,
            'failures' => array_map(function($failure) {
                return [
                    'reference' => $failure['paymentReference'] ?? 'N/A',
                    'amount' => $failure['amount'] ?? 'N/A',
                    'error' => $failure['error'] ?? 'Unknown',
                ];
            }, $failedPayments),
        ]);
    }
}
