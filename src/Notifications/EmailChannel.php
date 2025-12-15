<?php

declare(strict_types=1);

namespace App\Notifications;

use Psr\Log\LoggerInterface;

/**
 * Email Channel
 * Sends notifications via email (mock implementation)
 */
class EmailChannel implements NotificationChannelInterface
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function send(?string $email, ?string $phone, string $subject, string $message): bool
    {
        if ($email === null || $email === '') {
            return false;
        }

        // Mock email sending - in real implementation use mail() or SMTP library
        $this->logger->info('Email sent (mock)', [
            'to' => $email,
            'subject' => $subject,
            'message' => $message,
        ]);

        // In production: return mail($email, $subject, $message);
        return true;
    }

    public function supportsEmail(): bool
    {
        return true;
    }

    public function supportsSms(): bool
    {
        return false;
    }
}
