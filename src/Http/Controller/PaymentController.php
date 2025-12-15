<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Models\Payment;
use App\Validators\PaymentValidator;
use App\Services\PaymentProcessor;
use App\Http\Router;
use Psr\Log\LoggerInterface;

class PaymentController
{
    private PaymentValidator $validator;
    private PaymentProcessor $processor;
    private LoggerInterface $logger;

    public function __construct(
        PaymentValidator $validator,
        PaymentProcessor $processor,
        LoggerInterface $logger
    ) {
        $this->validator = $validator;
        $this->processor = $processor;
        $this->logger = $logger;
    }

    public function createPayment(): void
    {
        $data = Router::input();

        if ($data === null) {
            $this->logger->warning('Invalid JSON in payment request');
            Router::response(400, [
                'error' => 'Invalid JSON',
                'message' => 'Request body must contain valid JSON',
            ]);
            return;
        }

        $validation = $this->validator->validate($data);

        if (!$validation['valid']) {
            $this->logger->warning('Payment validation failed', [
                'errors' => $validation['errors'],
                'data' => $data,
            ]);

            Router::response(400, [
                'error' => 'Validation failed',
                'message' => implode(', ', $validation['errors']),
                'errors' => $validation['errors'],
            ]);
            return;
        }

        try {
            $paymentDate = $this->validator->parseDate(
                $data['paymentDate'] ?? $data['payment_date'] ?? 'now'
            );

            $payment = new Payment(
                $data['firstname'] ?? '',
                $data['lastname'] ?? '',
                $paymentDate,
                (string)$data['amount'],
                $data['description'] ?? '',
                $data['paymentReference'] ?? $data['payment_reference'] ?? null,
                $data['refId'] ?? $data['ref_id'] ?? null,
                null,
                Payment::STATE_PENDING,
                $data['nationalSecurityNumber'] ?? $data['national_security_number'] ?? null
            );

            $result = $this->processor->process($payment);

            if (!$result['success']) {
                if ($result['exitCode'] === PaymentValidator::EXIT_CODE_DUPLICATE) {
                    Router::response(409, [
                        'error' => 'Duplicate payment',
                        'message' => $result['message'],
                    ]);
                    return;
                }

                Router::response(400, [
                    'error' => 'Payment processing failed',
                    'message' => $result['message'],
                ]);
                return;
            }

            $this->logger->info('Payment created via API', [
                'payment_id' => $result['payment']->getId(),
            ]);

            Router::response(201, [
                'success' => true,
                'message' => $result['message'],
                'data' => [
                    'payment_id' => $result['payment']->getId(),
                    'loan_reference' => $result['payment']->getLoanReference(),
                    'state' => $result['payment']->getState(),
                    'amount' => $result['payment']->getAmount(),
                ],
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Payment API error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            Router::response(500, [
                'error' => 'Internal server error',
                'message' => 'An unexpected error occurred',
            ]);
        }
    }
}
