<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\Customer;
use App\Services\Database;

class CustomerRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @param string $id
     * @return Customer|null
     */
    public function findById(string $id): ?Customer
    {
        $data = $this->db->queryFirst(
            'SELECT * FROM customers WHERE id = ?',
            [$id]
        );

        return $data ? Customer::fromArray($data) : null;
    }

    /**
     * @param string $ssn
     * @return Customer|null
     */
    public function findBySsn(string $ssn): ?Customer
    {
        $data = $this->db->queryFirst(
            'SELECT * FROM customers WHERE ssn = ?',
            [$ssn]
        );

        return $data ? Customer::fromArray($data) : null;
    }

    /**
     * @return Customer[]
     */
    public function findAll(): array
    {
        $rows = $this->db->query('SELECT * FROM customers ORDER BY lastname, firstname');
        
        return array_map(fn($row) => Customer::fromArray($row), $rows);
    }

    /**
     * @param Customer $customer
     * @return Customer
     */
    public function save(Customer $customer): Customer
    {
        if ($customer->getId() === null) {
            return $this->insert($customer);
        }

        return $this->update($customer);
    }

    /**
     * Insert new customer
     *
     * @param Customer $customer
     * @return Customer
     */
    private function insert(Customer $customer): Customer
    {
        $id = $this->db->queryFirst(
            'INSERT INTO customers (firstname, lastname, ssn, email, phone) 
             VALUES (?, ?, ?, ?, ?) 
             RETURNING id',
            [
                $customer->getFirstname(),
                $customer->getLastname(),
                $customer->getSsn(),
                $customer->getEmail(),
                $customer->getPhone(),
            ]
        )['id'];

        $customer->setId($id);
        return $customer;
    }

    /**
     * Update existing customer
     *
     * @param Customer $customer
     * @return Customer
     */
    private function update(Customer $customer): Customer
    {
        $this->db->execute(
            'UPDATE customers 
             SET firstname = ?, lastname = ?, ssn = ?, email = ?, phone = ?
             WHERE id = ?',
            [
                $customer->getFirstname(),
                $customer->getLastname(),
                $customer->getSsn(),
                $customer->getEmail(),
                $customer->getPhone(),
                $customer->getId(),
            ]
        );

        return $customer;
    }

    /**
     * Delete customer
     *
     * @param string $id
     * @return bool
     */
    public function delete(string $id): bool
    {
        return $this->db->execute('DELETE FROM customers WHERE id = ?', [$id]) > 0;
    }
}
