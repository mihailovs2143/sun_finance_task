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
use App\Http\Router;
use App\Http\Controller\PaymentController;

// Load configuration
$config = require __DIR__ . '/../config/config.php';

// Initialize logger
$logger = Logger::create(
    $config['logging']['path'],
    $config['logging']['level']
);

try {
    // Initialize database
    $db = new Database($config['database']);

    // Initialize repositories
    $paymentRepo = new PaymentRepository($db);
    $loanRepo = new LoanRepository($db);
    $paymentOrderRepo = new PaymentOrderRepository($db);
    $customerRepo = new CustomerRepository($db);

    // Initialize validator
    $validator = new PaymentValidator();

    // Initialize notification service
    $notificationService = new NotificationService($logger);

    // Initialize payment processor
    $processor = new PaymentProcessor(
        $paymentRepo,
        $loanRepo,
        $paymentOrderRepo,
        $customerRepo,
        $validator,
        $logger,
        $notificationService
    );

    // Initialize controller
    $controller = new PaymentController($validator, $processor, $logger);

    // Define routes (Laravel-style)
    Router::post('/api/payment', [$controller, 'createPayment']);

    // Dispatch request
    Router::dispatch();

} catch (Exception $e) {
    $logger->error('API initialization error', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
    ]);

    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'Internal server error',
        'message' => 'Failed to initialize API',
    ]);
    exit(1);
}
