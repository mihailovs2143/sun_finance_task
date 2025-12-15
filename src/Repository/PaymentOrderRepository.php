<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\PaymentOrder;
use App\Services\Database;

class PaymentOrderRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @param string $id
     * @return PaymentOrder|null
     */
    public function findById(string $id): ?PaymentOrder
    {
        $data = $this->db->queryFirst(
            'SELECT * FROM payment_orders WHERE id = ?',
            [$id]
        );

        return $data ? PaymentOrder::fromArray($data) : null;
    }

    /**
     * @param string $paymentId
     * @return PaymentOrder[]
     */
    public function findByPaymentId(string $paymentId): array
    {
        $rows = $this->db->query(
            'SELECT * FROM payment_orders WHERE payment_id = ? ORDER BY created_at DESC',
            [$paymentId]
        );

        return array_map(fn($row) => PaymentOrder::fromArray($row), $rows);
    }

    /**
     * @param string $customerId
     * @return PaymentOrder[]
     */
    public function findByCustomerId(string $customerId): array
    {
        $rows = $this->db->query(
            'SELECT * FROM payment_orders WHERE customer_id = ? ORDER BY created_at DESC',
            [$customerId]
        );

        return array_map(fn($row) => PaymentOrder::fromArray($row), $rows);
    }

    /**
     * @return PaymentOrder[]
     */
    public function findPending(): array
    {
        $rows = $this->db->query(
            'SELECT * FROM payment_orders WHERE state = ? ORDER BY created_at ASC',
            [PaymentOrder::STATE_PENDING]
        );

        return array_map(fn($row) => PaymentOrder::fromArray($row), $rows);
    }

    /**
     * Find all payment orders
     *
     * @return PaymentOrder[]
     */
    public function findAll(): array
    {
        $rows = $this->db->query('SELECT * FROM payment_orders ORDER BY created_at DESC');
        
        return array_map(fn($row) => PaymentOrder::fromArray($row), $rows);
    }

    /**
     * Save payment order (insert or update)
     *
     * @param PaymentOrder $paymentOrder
     * @return PaymentOrder
     */
    public function save(PaymentOrder $paymentOrder): PaymentOrder
    {
        if ($paymentOrder->getId() === null) {
            return $this->insert($paymentOrder);
        }

        return $this->update($paymentOrder);
    }

    /**
     * Insert new payment order
     *
     * @param PaymentOrder $paymentOrder
     * @return PaymentOrder
     */
    private function insert(PaymentOrder $paymentOrder): PaymentOrder
    {
        $id = $this->db->queryFirst(
            'INSERT INTO payment_orders 
             (payment_id, customer_id, loan_reference, amount, type, state) 
             VALUES (?, ?, ?, ?, ?, ?) 
             RETURNING id',
            [
                $paymentOrder->getPaymentId(),
                $paymentOrder->getCustomerId(),
                $paymentOrder->getLoanReference(),
                $paymentOrder->getAmount(),
                $paymentOrder->getType(),
                $paymentOrder->getState(),
            ]
        )['id'];

        $paymentOrder->setId($id);
        return $paymentOrder;
    }

    /**
     * Update existing payment order
     *
     * @param PaymentOrder $paymentOrder
     * @return PaymentOrder
     */
    private function update(PaymentOrder $paymentOrder): PaymentOrder
    {
        $this->db->execute(
            'UPDATE payment_orders 
             SET payment_id = ?, customer_id = ?, loan_reference = ?, 
                 amount = ?, type = ?, state = ?
             WHERE id = ?',
            [
                $paymentOrder->getPaymentId(),
                $paymentOrder->getCustomerId(),
                $paymentOrder->getLoanReference(),
                $paymentOrder->getAmount(),
                $paymentOrder->getType(),
                $paymentOrder->getState(),
                $paymentOrder->getId(),
            ]
        );

        return $paymentOrder;
    }

    /**
     * Delete payment order
     *
     * @param string $id
     * @return bool
     */
    public function delete(string $id): bool
    {
        return $this->db->execute('DELETE FROM payment_orders WHERE id = ?', [$id]) > 0;
    }
}
