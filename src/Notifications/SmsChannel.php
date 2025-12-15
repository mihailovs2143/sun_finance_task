<?php

declare(strict_types=1);

namespace App\Notifications;

use Psr\Log\LoggerInterface;

/**
 * SMS Channel
 * Sends notifications via SMS (mock implementation)
 */
class SmsChannel implements NotificationChannelInterface
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function send(?string $email, ?string $phone, string $subject, string $message): bool
    {
        if ($phone === null || $phone === '') {
            return false;
        }

        // Mock SMS sending - in real implementation use SMS gateway API
        $this->logger->info('SMS sent (mock)', [
            'to' => $phone,
            'message' => $message,
        ]);

        // In production: call SMS gateway API
        return true;
    }

    public function supportsEmail(): bool
    {
        return false;
    }

    public function supportsSms(): bool
    {
        return true;
    }
}
