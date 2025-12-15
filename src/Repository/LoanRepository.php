<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\Loan;
use App\Services\Database;

class LoanRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @param string $id
     * @return Loan|null
     */
    public function findById(string $id): ?Loan
    {
        $data = $this->db->queryFirst(
            'SELECT * FROM loans WHERE id = ?',
            [$id]
        );

        return $data ? Loan::fromArray($data) : null;
    }

    /**
     * @param string $reference
     * @return Loan|null
     */
    public function findByReference(string $reference): ?Loan
    {
        $data = $this->db->queryFirst(
            'SELECT * FROM loans WHERE reference = ?',
            [$reference]
        );

        return $data ? Loan::fromArray($data) : null;
    }

    /**
     * @param string $customerId
     * @return Loan[]
     */
    public function findByCustomerId(string $customerId): array
    {
        $rows = $this->db->query(
            'SELECT * FROM loans WHERE customer_id = ? ORDER BY created_at DESC',
            [$customerId]
        );

        return array_map(fn($row) => Loan::fromArray($row), $rows);
    }

    /**
     * @param string $customerId
     * @return Loan[]
     */
    public function findActiveByCustomerId(string $customerId): array
    {
        $rows = $this->db->query(
            'SELECT * FROM loans WHERE customer_id = ? AND state = ? ORDER BY created_at DESC',
            [$customerId, Loan::STATE_ACTIVE]
        );

        return array_map(fn($row) => Loan::fromArray($row), $rows);
    }

    /**
     * Find all loans
     *
     * @return Loan[]
     */
    public function findAll(): array
    {
        $rows = $this->db->query('SELECT * FROM loans ORDER BY created_at DESC');
        
        return array_map(fn($row) => Loan::fromArray($row), $rows);
    }

    /**
     * Save loan (insert or update)
     *
     * @param Loan $loan
     * @return Loan
     */
    public function save(Loan $loan): Loan
    {
        if ($loan->getId() === null) {
            return $this->insert($loan);
        }

        return $this->update($loan);
    }

    /**
     * Insert new loan
     *
     * @param Loan $loan
     * @return Loan
     */
    private function insert(Loan $loan): Loan
    {
        $id = $this->db->queryFirst(
            'INSERT INTO loans (customer_id, reference, state, amount_issued, amount_to_pay, amount_paid) 
             VALUES (?, ?, ?, ?, ?, ?) 
             RETURNING id',
            [
                $loan->getCustomerId(),
                $loan->getReference(),
                $loan->getState(),
                $loan->getAmountIssued(),
                $loan->getAmountToPay(),
                $loan->getAmountPaid(),
            ]
        )['id'];

        $loan->setId($id);
        return $loan;
    }

    /**
     * Update existing loan
     *
     * @param Loan $loan
     * @return Loan
     */
    private function update(Loan $loan): Loan
    {
        $this->db->execute(
            'UPDATE loans 
             SET customer_id = ?, reference = ?, state = ?, 
                 amount_issued = ?, amount_to_pay = ?, amount_paid = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?',
            [
                $loan->getCustomerId(),
                $loan->getReference(),
                $loan->getState(),
                $loan->getAmountIssued(),
                $loan->getAmountToPay(),
                $loan->getAmountPaid(),
                $loan->getId(),
            ]
        );

        return $loan;
    }

    /**
     * Delete loan
     *
     * @param string $id
     * @return bool
     */
    public function delete(string $id): bool
    {
        return $this->db->execute('DELETE FROM loans WHERE id = ?', [$id]) > 0;
    }
}
