#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\Database;

$config = require __DIR__ . '/../config/config.php';
$dbConfig = $config['database'];

// Parse command line arguments
$options = getopt('', ['seed', 'force']);
$shouldSeed = isset($options['seed']);
$forceReset = isset($options['force']);

echo "Database: {$dbConfig['database']} on {$dbConfig['host']}:{$dbConfig['port']}\n\n";

if ($forceReset) {
    echo "Force mode: Dropping all tables...\n";
}

try {
    $db = new Database($dbConfig);
    
    // Drop tables if force mode
    if ($forceReset) {
        $dropSchema = <<<SQL
            DROP TABLE IF EXISTS payment_orders CASCADE;
            DROP TABLE IF EXISTS payments CASCADE;
            DROP TABLE IF EXISTS loans CASCADE;
            DROP TABLE IF EXISTS customers CASCADE;
            DROP EXTENSION IF EXISTS "uuid-ossp";
            SQL;
        $db->exec($dropSchema);
        echo "✓ Existing tables dropped\n\n";
    }
    
    echo "Creating database schema...\n";
    
    // Create tables
    $schema = <<<SQL
        -- Enable UUID extension for PostgreSQL
        CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

        -- Customers table
        CREATE TABLE IF NOT EXISTS customers (
            id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
            firstname VARCHAR(255) NOT NULL,
            lastname VARCHAR(255) NOT NULL,
            ssn VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(255),
            phone VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );

        -- Loans table
        CREATE TABLE IF NOT EXISTS loans (
            id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
            customer_id UUID NOT NULL,
            reference VARCHAR(50) NOT NULL UNIQUE,
            state VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
            amount_issued DECIMAL(10, 2) NOT NULL,
            amount_to_pay DECIMAL(10, 2) NOT NULL,
            amount_paid DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
        );

        -- Payments table
        CREATE TABLE IF NOT EXISTS payments (
            id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
            firstname VARCHAR(255) NOT NULL,
            lastname VARCHAR(255) NOT NULL,
            payment_date TIMESTAMP NOT NULL,
            amount DECIMAL(10, 2) NOT NULL,
            description TEXT NOT NULL,
            payment_reference VARCHAR(255) UNIQUE,
            ref_id VARCHAR(255) UNIQUE,
            loan_reference VARCHAR(50),
            state VARCHAR(30) NOT NULL DEFAULT 'PENDING',
            national_security_number VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (loan_reference) REFERENCES loans(reference) ON DELETE SET NULL
        );

        -- Payment orders (refunds) table
        CREATE TABLE IF NOT EXISTS payment_orders (
            id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
            payment_id UUID NOT NULL,
            customer_id UUID NOT NULL,
            loan_reference VARCHAR(50) NOT NULL,
            amount DECIMAL(10, 2) NOT NULL,
            type VARCHAR(20) NOT NULL DEFAULT 'REFUND',
            state VARCHAR(20) NOT NULL DEFAULT 'PENDING',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
            FOREIGN KEY (loan_reference) REFERENCES loans(reference) ON DELETE CASCADE
        );

        -- Create indexes
        CREATE INDEX IF NOT EXISTS idx_customers_ssn ON customers(ssn);
        CREATE INDEX IF NOT EXISTS idx_loans_reference ON loans(reference);
        CREATE INDEX IF NOT EXISTS idx_loans_customer_id ON loans(customer_id);
        CREATE INDEX IF NOT EXISTS idx_payments_payment_reference ON payments(payment_reference);
        CREATE INDEX IF NOT EXISTS idx_payments_ref_id ON payments(ref_id);
        CREATE INDEX IF NOT EXISTS idx_payments_loan_reference ON payments(loan_reference);
        CREATE INDEX IF NOT EXISTS idx_payments_payment_date ON payments(payment_date);
        CREATE INDEX IF NOT EXISTS idx_payment_orders_payment_id ON payment_orders(payment_id);
        SQL;

    $db->exec($schema);
    
    echo "✓ Database schema created successfully!\n";
    
    // Seed data if requested
    if ($shouldSeed) {
        echo "Loading seed data from JSON files...\n\n";
        
        // Load customers
        $customersFile = __DIR__ . '/../exampleData/json/customers.json';
        if (file_exists($customersFile)) {
            $customersJson = file_get_contents($customersFile);
            $customers = json_decode($customersJson, true);
            
            if (is_array($customers)) {
                echo "Loading " . count($customers) . " customers...\n";
                
                foreach ($customers as $customer) {
                    try {
                        $db->execute(
                            'INSERT INTO customers (id, firstname, lastname, ssn, email, phone) 
                             VALUES (?, ?, ?, ?, ?, ?) 
                             ON CONFLICT (id) DO NOTHING',
                            [
                                $customer['id'],
                                $customer['firstname'],
                                $customer['lastname'],
                                $customer['ssn'],
                                $customer['email'] ?? null,
                                $customer['phone'] ?? null
                            ]
                        );
                    } catch (Exception $e) {
                        echo "  !!!!  Failed to insert customer {$customer['id']}: {$e->getMessage()}\n";
                    }
                }
                echo "✓ Customers loaded\n";
            }
        } else {
            echo "!!!!  Customers file not found: {$customersFile}\n";
        }
        
        // Load loans
        $loansFile = __DIR__ . '/../exampleData/json/loans.json';
        if (file_exists($loansFile)) {
            $loansJson = file_get_contents($loansFile);
            $loans = json_decode($loansJson, true);
            
            if (is_array($loans)) {
                echo "Loading " . count($loans) . " loans...\n";
                
                foreach ($loans as $loan) {
                    try {
                        $db->execute(
                            'INSERT INTO loans (id, customer_id, reference, state, amount_issued, amount_to_pay, amount_paid) 
                             VALUES (?, ?, ?, ?, ?, ?, ?) 
                             ON CONFLICT (id) DO NOTHING',
                            [
                                $loan['id'],
                                $loan['customerId'],
                                $loan['reference'],
                                $loan['state'],
                                $loan['amount_issued'],
                                $loan['amount_to_pay'],
                                '0.00'
                            ]
                        );
                    } catch (Exception $e) {
                        echo "  !!!!  Failed to insert loan {$loan['id']}: {$e->getMessage()}\n";
                    }
                }
                echo "✓ Loans loaded\n";
            }
        } else {
            echo "!!!!  Loans file not found: {$loansFile}\n";
        }
        
        echo "\n✓ Seed data loaded successfully!\n";
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\nDone!\n";

exit(0);
