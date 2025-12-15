<?php

declare(strict_types=1);

namespace App\Validators;

use DateTime;
use Exception;

class PaymentValidator
{
    // Exit codes for console
    public const EXIT_CODE_SUCCESS = 0;
    public const EXIT_CODE_DUPLICATE = 1;
    public const EXIT_CODE_NEGATIVE_AMOUNT = 2;
    public const EXIT_CODE_INVALID_DATE = 3;

    /**
     * @param array<string, mixed> $data
     * @return array{valid: bool, errors: array<string>, exitCode: int}
     */
    public function validate(array $data): array
    {
        $errors = [];
        $exitCode = self::EXIT_CODE_SUCCESS;

        // Validate and sanitize firstname
        $firstname = $data['firstname'] ?? $data['payerName'] ?? '';
        $firstname = $this->sanitizeString($firstname);
        if (empty($firstname)) {
            $errors[] = 'First name is required';
        }

        // Validate and sanitize lastname
        $lastname = $data['lastname'] ?? $data['payerSurname'] ?? '';
        $lastname = $this->sanitizeString($lastname);
        if (empty($lastname)) {
            $errors[] = 'Last name is required';
        }

        // Validate amount - must be positive number
        if (!isset($data['amount']) || $data['amount'] === '' || $data['amount'] === null) {
            $errors[] = 'Amount is required';
            if ($exitCode === self::EXIT_CODE_SUCCESS) {
                $exitCode = self::EXIT_CODE_NEGATIVE_AMOUNT;
            }
        } else {
            $amount = trim((string)$data['amount']);
            if (!is_numeric($amount)) {
                $errors[] = 'Amount must be a valid number';
                if ($exitCode === self::EXIT_CODE_SUCCESS) {
                    $exitCode = self::EXIT_CODE_NEGATIVE_AMOUNT;
                }
            } else {
                $amountFloat = (float)$amount;
                if ($amountFloat <= 0) {
                    $errors[] = 'Amount must be a positive number';
                    if ($exitCode === self::EXIT_CODE_SUCCESS) {
                        $exitCode = self::EXIT_CODE_NEGATIVE_AMOUNT;
                    }
                } elseif ($amountFloat > 999999999.99) {
                    $errors[] = 'Amount is too large';
                    if ($exitCode === self::EXIT_CODE_SUCCESS) {
                        $exitCode = self::EXIT_CODE_NEGATIVE_AMOUNT;
                    }
                }
            }
        }

        // Validate date
        $dateString = $data['paymentDate'] ?? $data['payment_date'] ?? '';
        $dateString = trim((string)$dateString);
        if (empty($dateString)) {
            $errors[] = 'Payment date is required';
            if ($exitCode === self::EXIT_CODE_SUCCESS) {
                $exitCode = self::EXIT_CODE_INVALID_DATE;
            }
        } elseif (!$this->isValidDate($dateString)) {
            $errors[] = 'Invalid payment date format';
            if ($exitCode === self::EXIT_CODE_SUCCESS) {
                $exitCode = self::EXIT_CODE_INVALID_DATE;
            }
        }

        // Validate description (must contain loan reference)
        $description = $data['description'] ?? '';
        $description = $this->sanitizeString($description);
        if (empty($description)) {
            $errors[] = 'Description is required';
        } else {
            $loanRef = $this->extractLoanReference($description);
            if ($loanRef === null) {
                $errors[] = 'Description must contain valid loan reference (LN + 8 digits)';
            }
        }

        // Validate payment reference if provided
        if (isset($data['paymentReference']) && !empty($data['paymentReference'])) {
            $paymentRef = $this->sanitizeString($data['paymentReference']);
            if (strlen($paymentRef) > 255) {
                $errors[] = 'Payment reference is too long (max 255 characters)';
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'exitCode' => $exitCode,
        ];
    }

    /**
     * @param mixed $input
     * @return string
     */
    private function sanitizeString($input): string
    {
        if (!is_string($input)) {
            return '';
        }

        // Trim whitespace
        $input = trim($input);

        // Strip HTML tags and special characters
        $input = strip_tags($input);

        // Remove null bytes
        $input = str_replace("\0", '', $input);

        return $input;
    }

    /**
     * @param mixed $dateString
     * @return bool
     */
    public function isValidDate($dateString): bool
    {
        if (!is_string($dateString) || empty(trim($dateString))) {
            return false;
        }

        $dateString = trim($dateString);

        try {
            // Try YmdHis format first (20221212071629)
            if (preg_match('/^\d{14}$/', $dateString)) {
                $date = DateTime::createFromFormat('YmdHis', $dateString);
                if ($date !== false && $date->format('YmdHis') === $dateString) {
                    // Validate the date is reasonable
                    return $this->isReasonableDate($date);
                }
                return false;
            }

            // Try common formats with strict validation
            $formats = [
                'Y-m-d H:i:s',
                'Y-m-d\TH:i:s\Z',
                'Y-m-d\TH:i:sP',
                'Y-m-d',
                'D, d M Y H:i:s O', // RFC 2822
            ];

            foreach ($formats as $format) {
                $date = DateTime::createFromFormat($format, $dateString);
                if ($date !== false && $date->format($format) === $dateString) {
                    return $this->isReasonableDate($date);
                }
            }

            // Try generic parsing as fallback (less strict)
            $date = new DateTime($dateString);
            return $this->isReasonableDate($date);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * @param DateTime $date
     * @return bool
     */
    private function isReasonableDate(DateTime $date): bool
    {
        $now = new DateTime();
        $minDate = new DateTime('2000-01-01');
        $maxDate = (clone $now)->modify('+10 years');

        return $date >= $minDate && $date <= $maxDate;
    }

    /**
     * @param string $dateString
     * @return DateTime
     * @throws Exception
     */
    public function parseDate(string $dateString): DateTime
    {
        // Try YmdHis format (20221212071629)
        if (preg_match('/^\d{14}$/', $dateString)) {
            $date = DateTime::createFromFormat('YmdHis', $dateString);
            if ($date !== false) {
                return $date;
            }
        }

        // Try standard formats
        try {
            return new DateTime($dateString);
        } catch (Exception $e) {
            throw new Exception("Invalid date format: {$dateString}");
        }
    }

    /**
     * @param string $description
     * @return string|null LN + 8 digits
     */
    public function extractLoanReference(string $description): ?string
    {
        if (preg_match('/LN\d{8}/', $description, $matches)) {
            return $matches[0];
        }

        return null;
    }

    /**
     * @param string $reference
     * @return bool
     */
    public function isValidLoanReference(string $reference): bool
    {
        return preg_match('/^LN\d{8}$/', $reference) === 1;
    }

    /**
     * @param string $errorType duplicate|negative_amount|invalid_date
     * @return int
     */
    public function getExitCode(string $errorType): int
    {
        return match ($errorType) {
            'duplicate' => self::EXIT_CODE_DUPLICATE,
            'negative_amount' => self::EXIT_CODE_NEGATIVE_AMOUNT,
            'invalid_date' => self::EXIT_CODE_INVALID_DATE,
            default => self::EXIT_CODE_SUCCESS,
        };
    }
}
