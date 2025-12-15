<?php

declare(strict_types=1);

namespace App\Models;

use DateTime;

class Payment
{
    public const STATE_PENDING = 'PENDING';
    public const STATE_ASSIGNED = 'ASSIGNED';
    public const STATE_PARTIALLY_ASSIGNED = 'PARTIALLY_ASSIGNED';
    public const STATE_FAILED = 'FAILED';

    private ?string $id;
    private string $firstname;
    private string $lastname;
    private DateTime $paymentDate;
    private string $amount;
    private string $description;
    private ?string $paymentReference;
    private ?string $refId;
    private ?string $loanReference;
    private string $state;
    private ?string $nationalSecurityNumber;

    public function __construct(
        string $firstname,
        string $lastname,
        DateTime $paymentDate,
        string $amount,
        string $description,
        ?string $paymentReference = null,
        ?string $refId = null,
        ?string $loanReference = null,
        string $state = self::STATE_PENDING,
        ?string $nationalSecurityNumber = null,
        ?string $id = null
    ) {
        $this->id = $id;
        $this->firstname = $firstname;
        $this->lastname = $lastname;
        $this->paymentDate = $paymentDate;
        $this->amount = $amount;
        $this->description = $description;
        $this->paymentReference = $paymentReference;
        $this->refId = $refId;
        $this->loanReference = $loanReference;
        $this->state = $state;
        $this->nationalSecurityNumber = $nationalSecurityNumber;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function getFirstname(): string
    {
        return $this->firstname;
    }

    public function getLastname(): string
    {
        return $this->lastname;
    }

    public function getFullName(): string
    {
        return $this->firstname . ' ' . $this->lastname;
    }

    public function getPaymentDate(): DateTime
    {
        return $this->paymentDate;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getPaymentReference(): ?string
    {
        return $this->paymentReference;
    }

    public function getRefId(): ?string
    {
        return $this->refId;
    }

    public function getLoanReference(): ?string
    {
        return $this->loanReference;
    }

    public function setLoanReference(?string $loanReference): void
    {
        $this->loanReference = $loanReference;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function setState(string $state): void
    {
        $this->state = $state;
    }

    public function getNationalSecurityNumber(): ?string
    {
        return $this->nationalSecurityNumber;
    }

    public function isAssigned(): bool
    {
        return $this->state === self::STATE_ASSIGNED;
    }

    public function isPartiallyAssigned(): bool
    {
        return $this->state === self::STATE_PARTIALLY_ASSIGNED;
    }

    public function isPending(): bool
    {
        return $this->state === self::STATE_PENDING;
    }

    public function markAsAssigned(): void
    {
        $this->state = self::STATE_ASSIGNED;
    }

    public function markAsPartiallyAssigned(): void
    {
        $this->state = self::STATE_PARTIALLY_ASSIGNED;
    }

    public function markAsFailed(): void
    {
        $this->state = self::STATE_FAILED;
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $paymentDate = $data['paymentDate'] ?? $data['payment_date'] ?? 'now';
        if (is_string($paymentDate)) {
            $paymentDate = new DateTime($paymentDate);
        }

        return new self(
            $data['firstname'] ?? $data['payerName'] ?? '',
            $data['lastname'] ?? $data['payerSurname'] ?? '',
            $paymentDate,
            $data['amount'] ?? '0.00',
            $data['description'] ?? '',
            $data['paymentReference'] ?? $data['payment_reference'] ?? null,
            $data['refId'] ?? $data['ref_id'] ?? null,
            $data['loanReference'] ?? $data['loan_reference'] ?? null,
            $data['state'] ?? self::STATE_PENDING,
            $data['nationalSecurityNumber'] ?? $data['national_security_number'] ?? null,
            $data['id'] ?? null
        );
    }

    /**
     * Convert to array
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'payment_date' => $this->paymentDate->format('Y-m-d H:i:s'),
            'amount' => $this->amount,
            'description' => $this->description,
            'payment_reference' => $this->paymentReference,
            'ref_id' => $this->refId,
            'loan_reference' => $this->loanReference,
            'state' => $this->state,
            'national_security_number' => $this->nationalSecurityNumber,
        ];
    }
}
