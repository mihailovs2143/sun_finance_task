<?php

declare(strict_types=1);

namespace App\Notifications;

interface NotificationChannelInterface
{
    /**
     * @param string|null $email
     * @param string|null $phone
     * @param string $subject
     * @param string $message
     * @return bool
     */
    public function send(?string $email, ?string $phone, string $subject, string $message): bool;

    /**
     * @return bool
     */
    public function supportsEmail(): bool;

    /**
     * @return bool
     */
    public function supportsSms(): bool;
}
