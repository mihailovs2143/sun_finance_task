#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\Database;
use App\Services\Logger;
use App\Services\PaymentProcessor;
use App\Services\NotificationService;
use App\Repository\PaymentRepository;
use App\Repository\LoanRepository;
use App\Repository\PaymentOrderRepository;
use App\Repository\CustomerRepository;
use App\Validators\PaymentValidator;
use App\Utils\CsvReader;
use App\Models\Payment;

// Parse command line arguments
$options = getopt('', ['file:']);

if (!isset($options['file'])) {
    echo "Error: Missing required argument --file\n";
    echo "Usage: import --file=<FILE_PATH>\n";
    exit(1);
}

$filePath = $options['file'];

// Load configuration
$config = require __DIR__ . '/../config/config.php';
$logger = Logger::create($config['logging']['path'], $config['logging']['level']);

try {
    // Initialize services
    $db = new Database($config['database']);
    $paymentRepo = new PaymentRepository($db);
    $loanRepo = new LoanRepository($db);
    $paymentOrderRepo = new PaymentOrderRepository($db);
    $customerRepo = new CustomerRepository($db);
    $validator = new PaymentValidator();
    
    $notificationService = new NotificationService($logger);
    
    $processor = new PaymentProcessor(
        $paymentRepo,
        $loanRepo,
        $paymentOrderRepo,
        $customerRepo,
        $validator,
        $logger,
        $notificationService
    );

    // Read CSV file
    $csvReader = new CsvReader($filePath);
    
    if (!$csvReader->isValid()) {
        echo "Error: File not found or not readable: {$filePath}\n";
        $logger->error('CSV file not found', ['file' => $filePath]);
        exit(1);
    }

    $payments = $csvReader->readWithHeaders();
    
    if (empty($payments)) {
        echo "Warning: No payments found in file\n";
        exit(0);
    }

    echo "Processing " . count($payments) . " payments from CSV...\n";
    
    $successCount = 0;
    $failedCount = 0;
    $lineErrors = [];
    $exitCode = 0;
    

    foreach ($payments as $index => $paymentData) {
        // If there was an error in previous iteration, record it to throw at the end
        if($exitCode !== 0) $lineErrors[$lineNumber] = $exitCode;
        //reset exitcode
        $exitCode = 0;
        $lineNumber = $index + 2; // +1 for header, +1 for 1-based indexing
        
        try {
            // Map CSV columns to expected format
            $data = [
                'firstname' => $paymentData['payerName'] ?? '',
                'lastname' => $paymentData['payerSurname'] ?? '',
                'paymentDate' => $paymentData['paymentDate'] ?? '',
                'amount' => $paymentData['amount'] ?? '',
                'description' => $paymentData['description'] ?? '',
                'paymentReference' => $paymentData['paymentReference'] ?? null,
                'nationalSecurityNumber' => $paymentData['nationalSecurityNumber'] ?? null,
            ];

            // Validate payment data
            $validation = $validator->validate($data);
            
            if (!$validation['valid']) {
                echo "Line {$lineNumber}: X Validation failed - " . implode(', ', $validation['errors']) . "\n";
                $failedCount++;
                
                // Set exit code based on error type (last error wins)
                $exitCode = $validation['exitCode'];
                
                $logger->warning('CSV payment validation failed', [
                    'line' => $lineNumber,
                    'errors' => $validation['errors'],
                ]);
                continue;
            }

            // Parse date
            $paymentDate = $validator->parseDate($data['paymentDate']);

            // Create payment model
            $payment = new Payment(
                $data['firstname'],
                $data['lastname'],
                $paymentDate,
                (string)$data['amount'],
                $data['description'],
                $data['paymentReference'],
                null, // refId not in CSV
                null,
                Payment::STATE_PENDING,
                $data['nationalSecurityNumber']
            );

            // Process payment
            $result = $processor->process($payment);

            if ($result['success']) {
                echo "Line {$lineNumber}: ✓ Payment processed - {$result['payment']->getLoanReference()} - {$result['payment']->getState()}\n";
                $successCount++;
            } else {
                echo "Line {$lineNumber}: X Processing failed - {$result['message']}\n";
                $failedCount++;
                
                // Set exit code based on error type (last error wins)
                $exitCode = $result['exitCode'];
            }

        } catch (Exception $e) {
            echo "Line {$lineNumber}: X Error - {$e->getMessage()}\n";
            $failedCount++;
            
            // Set exit code to generic error (last error wins)
            $exitCode = 1;
            
            $logger->error('CSV payment processing error', [
                'line' => $lineNumber,
                'error' => $e->getMessage(),
            ]);
        }
    }

    echo "\n=== Import Summary ===\n";
    echo "Total: " . count($payments) . "\n";
    echo "Success: {$successCount}\n";
    echo "Failed: {$failedCount}\n";

    if (!empty($lineErrors)) {
        echo "Errors encountered on lines:\n";
        foreach ($lineErrors as $line => $code) {
            echo "  Line {$line}: Exit Code {$code}\n";
            if ($code > $exitCode) {
                $exitCode = $code;
            }
        }
    }
    
    exit($exitCode);

} catch (Exception $e) {
    echo "Fatal error: {$e->getMessage()}\n";
    $logger->error('Import fatal error', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
    ]);
    exit(1);
}
