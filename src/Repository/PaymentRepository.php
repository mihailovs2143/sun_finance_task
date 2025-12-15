<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\Payment;
use App\Services\Database;
use DateTime;

class PaymentRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @param string $id
     * @return Payment|null
     */
    public function findById(string $id): ?Payment
    {
        $data = $this->db->queryFirst(
            'SELECT * FROM payments WHERE id = ?',
            [$id]
        );

        return $data ? Payment::fromArray($data) : null;
    }

    /**
     * @param string $paymentReference
     * @return Payment|null
     */
    public function findByPaymentReference(string $paymentReference): ?Payment
    {
        $data = $this->db->queryFirst(
            'SELECT * FROM payments WHERE payment_reference = ?',
            [$paymentReference]
        );

        return $data ? Payment::fromArray($data) : null;
    }

    /**
     * @param string $refId
     * @return Payment|null
     */
    public function findByRefId(string $refId): ?Payment
    {
        $data = $this->db->queryFirst(
            'SELECT * FROM payments WHERE ref_id = ?',
            [$refId]
        );

        return $data ? Payment::fromArray($data) : null;
    }

    /**
     * @param string|null $paymentReference
     * @param string|null $refId
     * @return bool
     */
    public function existsByReference(?string $paymentReference, ?string $refId): bool
    {
        if ($paymentReference !== null) {
            $result = $this->db->queryFirst(
                'SELECT COUNT(*) as count FROM payments WHERE payment_reference = ?',
                [$paymentReference]
            );
            if ($result && $result['count'] > 0) {
                return true;
            }
        }

        if ($refId !== null) {
            $result = $this->db->queryFirst(
                'SELECT COUNT(*) as count FROM payments WHERE ref_id = ?',
                [$refId]
            );
            if ($result && $result['count'] > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $loanReference
     * @return Payment[]
     */
    public function findByLoanReference(string $loanReference): array
    {
        $rows = $this->db->query(
            'SELECT * FROM payments WHERE loan_reference = ? ORDER BY payment_date DESC',
            [$loanReference]
        );

        return array_map(fn($row) => Payment::fromArray($row), $rows);
    }

    /**
     * @param DateTime $date
     * @return Payment[]
     */
    public function findByDate(DateTime $date): array
    {
        $startOfDay = $date->format('Y-m-d 00:00:00');
        $endOfDay = $date->format('Y-m-d 23:59:59');

        $rows = $this->db->query(
            'SELECT * FROM payments 
             WHERE payment_date >= ? AND payment_date <= ?
             ORDER BY payment_date DESC',
            [$startOfDay, $endOfDay]
        );

        return array_map(fn($row) => Payment::fromArray($row), $rows);
    }

    /**
     * @return Payment[]
     */
    public function findFailed(): array
    {
        $rows = $this->db->query(
            'SELECT * FROM payments WHERE state = ? ORDER BY payment_date DESC',
            [Payment::STATE_FAILED]
        );

        return array_map(fn($row) => Payment::fromArray($row), $rows);
    }

    /**
     * @return Payment[]
     */
    public function findAll(): array
    {
        $rows = $this->db->query('SELECT * FROM payments ORDER BY payment_date DESC');
        
        return array_map(fn($row) => Payment::fromArray($row), $rows);
    }

    /**
     * @param Payment $payment
     * @return Payment
     */
    public function save(Payment $payment): Payment
    {
        if ($payment->getId() === null) {
            return $this->insert($payment);
        }

        return $this->update($payment);
    }

    /**
     * Insert new payment
     *
     * @param Payment $payment
     * @return Payment
     */
    private function insert(Payment $payment): Payment
    {
        $id = $this->db->queryFirst(
            'INSERT INTO payments 
             (firstname, lastname, payment_date, amount, description, 
              payment_reference, ref_id, loan_reference, state, national_security_number) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) 
             RETURNING id',
            [
                $payment->getFirstname(),
                $payment->getLastname(),
                $payment->getPaymentDate()->format('Y-m-d H:i:s'),
                $payment->getAmount(),
                $payment->getDescription(),
                $payment->getPaymentReference(),
                $payment->getRefId(),
                $payment->getLoanReference(),
                $payment->getState(),
                $payment->getNationalSecurityNumber(),
            ]
        )['id'];

        $payment->setId($id);
        return $payment;
    }

    /**
     * @param Payment $payment
     * @return Payment
     */
    private function update(Payment $payment): Payment
    {
        $this->db->execute(
            'UPDATE payments 
             SET firstname = ?, lastname = ?, payment_date = ?, amount = ?, 
                 description = ?, payment_reference = ?, ref_id = ?, 
                 loan_reference = ?, state = ?, national_security_number = ?
             WHERE id = ?',
            [
                $payment->getFirstname(),
                $payment->getLastname(),
                $payment->getPaymentDate()->format('Y-m-d H:i:s'),
                $payment->getAmount(),
                $payment->getDescription(),
                $payment->getPaymentReference(),
                $payment->getRefId(),
                $payment->getLoanReference(),
                $payment->getState(),
                $payment->getNationalSecurityNumber(),
                $payment->getId(),
            ]
        );

        return $payment;
    }

    /**
     * @param string $id
     * @return bool
     */
    public function delete(string $id): bool
    {
        return $this->db->execute('DELETE FROM payments WHERE id = ?', [$id]) > 0;
    }
}
