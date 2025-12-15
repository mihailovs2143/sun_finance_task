<?php

declare(strict_types=1);

namespace App\Models;

use DateTime;

class PaymentOrder
{
    public const TYPE_REFUND = 'REFUND';
    public const STATE_PENDING = 'PENDING';
    public const STATE_PROCESSED = 'PROCESSED';

    private ?string $id;
    private string $paymentId;
    private string $customerId;
    private string $loanReference;
    private string $amount;
    private string $type;
    private string $state;
    private DateTime $createdAt;

    public function __construct(
        string $paymentId,
        string $customerId,
        string $loanReference,
        string $amount,
        string $type = self::TYPE_REFUND,
        string $state = self::STATE_PENDING,
        ?DateTime $createdAt = null,
        ?string $id = null
    ) {
        $this->id = $id;
        $this->paymentId = $paymentId;
        $this->customerId = $customerId;
        $this->loanReference = $loanReference;
        $this->amount = $amount;
        $this->type = $type;
        $this->state = $state;
        $this->createdAt = $createdAt ?? new DateTime();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function getPaymentId(): string
    {
        return $this->paymentId;
    }

    public function getCustomerId(): string
    {
        return $this->customerId;
    }

    public function getLoanReference(): string
    {
        return $this->loanReference;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function setState(string $state): void
    {
        $this->state = $state;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->createdAt;
    }

    public function isRefund(): bool
    {
        return $this->type === self::TYPE_REFUND;
    }

    public function isPending(): bool
    {
        return $this->state === self::STATE_PENDING;
    }

    public function markAsProcessed(): void
    {
        $this->state = self::STATE_PROCESSED;
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $createdAt = $data['createdAt'] ?? $data['created_at'] ?? null;
        if (is_string($createdAt)) {
            $createdAt = new DateTime($createdAt);
        }

        return new self(
            $data['paymentId'] ?? $data['payment_id'] ?? '',
            $data['customerId'] ?? $data['customer_id'] ?? '',
            $data['loanReference'] ?? $data['loan_reference'] ?? '',
            $data['amount'] ?? '0.00',
            $data['type'] ?? self::TYPE_REFUND,
            $data['state'] ?? self::STATE_PENDING,
            $createdAt,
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
            'payment_id' => $this->paymentId,
            'customer_id' => $this->customerId,
            'loan_reference' => $this->loanReference,
            'amount' => $this->amount,
            'type' => $this->type,
            'state' => $this->state,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}
