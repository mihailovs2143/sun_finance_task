#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\Database;
use App\Repository\PaymentRepository;

// Parse command line arguments
$options = getopt('', ['date:']);

if (!isset($options['date'])) {
    echo "Error: Missing required argument --date\n";
    echo "Usage: report --date=YYYY-MM-DD\n";
    exit(1);
}

$dateString = $options['date'];

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateString)) {
    echo "Error: Invalid date format. Use YYYY-MM-DD\n";
    exit(1);
}

try {
    $date = new DateTime($dateString);
} catch (Exception $e) {
    echo "Error: Invalid date: {$dateString}\n";
    exit(1);
}

// Load configuration
$config = require __DIR__ . '/../config/config.php';

try {
    // Initialize database and repository
    $db = new Database($config['database']);
    $paymentRepo = new PaymentRepository($db);

    // Get payments for the specified date
    $payments = $paymentRepo->findByDate($date);

    if (empty($payments)) {
        echo "No payments found for date: {$dateString}\n";
        exit(0);
    }

    // Display header
    echo "\n=== Payments Report for {$dateString} ===\n\n";
    echo str_pad("ID", 10) . " | ";
    echo str_pad("Time", 8) . " | ";
    echo str_pad("Payer", 25) . " | ";
    echo str_pad("Amount", 10, ' ', STR_PAD_LEFT) . " | ";
    echo str_pad("Loan Ref", 12) . " | ";
    echo str_pad("State", 20) . "\n";
    echo str_repeat("-", 100) . "\n";

    $totalAmount = 0.0;

    foreach ($payments as $payment) {
        $id = substr($payment->getId(), 0, 8);
        $time = $payment->getPaymentDate()->format('H:i:s');
        $payer = substr($payment->getFullName(), 0, 25);
        $amount = number_format((float)$payment->getAmount(), 2);
        $loanRef = $payment->getLoanReference() ?? 'N/A';
        $state = $payment->getState();

        echo str_pad($id, 10) . " | ";
        echo str_pad($time, 8) . " | ";
        echo str_pad($payer, 25) . " | ";
        echo str_pad($amount, 10, ' ', STR_PAD_LEFT) . " | ";
        echo str_pad($loanRef, 12) . " | ";
        echo str_pad($state, 20) . "\n";

        $totalAmount += (float)$payment->getAmount();
    }

    echo str_repeat("-", 100) . "\n";
    echo "Total payments: " . count($payments) . "\n";
    echo "Total amount: " . number_format($totalAmount, 2) . "\n";
    echo "\n";

    exit(0);

} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n";
    exit(1);
}
