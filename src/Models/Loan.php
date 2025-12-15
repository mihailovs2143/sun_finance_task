<?php

declare(strict_types=1);

namespace App\Models;

class Loan
{
    public const STATE_ACTIVE = 'ACTIVE';
    public const STATE_PAID = 'PAID';
    public const STATE_CANCELLED = 'CANCELLED';

    private ?string $id;
    private string $customerId;
    private string $reference;
    private string $state;
    private string $amountIssued;
    private string $amountToPay;
    private string $amountPaid;

    public function __construct(
        string $customerId,
        string $reference,
        string $amountIssued,
        string $amountToPay,
        string $state = self::STATE_ACTIVE,
        string $amountPaid = '0.00',
        ?string $id = null
    ) {
        $this->id = $id;
        $this->customerId = $customerId;
        $this->reference = $reference;
        $this->state = $state;
        $this->amountIssued = $amountIssued;
        $this->amountToPay = $amountToPay;
        $this->amountPaid = $amountPaid;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function getCustomerId(): string
    {
        return $this->customerId;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function setState(string $state): void
    {
        $this->state = $state;
    }

    public function getAmountIssued(): string
    {
        return $this->amountIssued;
    }

    public function getAmountToPay(): string
    {
        return $this->amountToPay;
    }

    public function getAmountPaid(): string
    {
        return $this->amountPaid;
    }

    public function setAmountPaid(string $amount): void
    {
        $this->amountPaid = $amount;
    }

    public function addPayment(string $amount): void
    {
        $result = (float)$this->amountPaid + (float)$amount;
        $this->amountPaid = number_format($result, 2, '.', '');
    }

    public function getRemainingAmount(): string
    {
        $result = (float)$this->amountToPay - (float)$this->amountPaid;
        return number_format($result, 2, '.', '');
    }

    public function isFullyPaid(): bool
    {
        return (float)$this->amountPaid >= (float)$this->amountToPay;
    }

    public function isPaid(): bool
    {
        return $this->state === self::STATE_PAID;
    }

    public function isActive(): bool
    {
        return $this->state === self::STATE_ACTIVE;
    }

    public function markAsPaid(): void
    {
        $this->state = self::STATE_PAID;
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['customerId'] ?? $data['customer_id'] ?? '',
            $data['reference'] ?? '',
            $data['amountIssued'] ?? $data['amount_issued'] ?? '0.00',
            $data['amountToPay'] ?? $data['amount_to_pay'] ?? '0.00',
            $data['state'] ?? self::STATE_ACTIVE,
            $data['amountPaid'] ?? $data['amount_paid'] ?? '0.00',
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
            'customer_id' => $this->customerId,
            'reference' => $this->reference,
            'state' => $this->state,
            'amount_issued' => $this->amountIssued,
            'amount_to_pay' => $this->amountToPay,
            'amount_paid' => $this->amountPaid,
        ];
    }
}
