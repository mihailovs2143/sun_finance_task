<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\PaymentProcessor;
use App\Services\Database;
use App\Repository\PaymentRepository;
use App\Repository\LoanRepository;
use App\Repository\PaymentOrderRepository;
use App\Repository\CustomerRepository;
use App\Validators\PaymentValidator;
use App\Services\Logger;
use App\Services\NotificationService;
use App\Models\Payment;
use App\Models\Loan;
use DateTime;

class PaymentProcessorTest extends TestCase
{
    private Database $db;
    private PaymentProcessor $processor;
    private LoanRepository $loanRepo;
    private CustomerRepository $customerRepo;

    protected function setUp(): void
    {
        $config = require __DIR__ . '/../../config/config.php';
        
        $this->db = new Database($config['database']);
        
        // Start transaction to rollback after test
        $this->db->beginTransaction();
        
        $logger = Logger::create($config['logging']['path'], 'debug');
        
        $paymentRepo = new PaymentRepository($this->db);
        $this->loanRepo = new LoanRepository($this->db);
        $paymentOrderRepo = new PaymentOrderRepository($this->db);
        $this->customerRepo = new CustomerRepository($this->db);
        $validator = new PaymentValidator();
        $notificationService = new NotificationService($logger);
        
        $this->processor = new PaymentProcessor(
            $paymentRepo,
            $this->loanRepo,
            $paymentOrderRepo,
            $this->customerRepo,
            $validator,
            $logger,
            $notificationService
        );
    }

    protected function tearDown(): void
    {
        // Rollback transaction to clean up test data
        $this->db->rollback();
        parent::tearDown();
    }

    public function testExactPaymentMatch(): void
    {
        $loan = $this->loanRepo->findByReference('LN12345678');
        $this->assertNotNull($loan, 'Test loan should exist');
        
        $initialRemaining = $loan->getRemainingAmount();
        
        $payment = new Payment(
            'John',
            'Doe',
            new DateTime(),
            $initialRemaining,
            'LN12345678',
            'test_exact_' . time(),
            null,
            null,
            Payment::STATE_PENDING,
            null
        );
        
        $result = $this->processor->process($payment);
        
        $this->assertTrue($result['success']);
        $this->assertEquals(Payment::STATE_ASSIGNED, $result['payment']->getState());
        
        $updatedLoan = $this->loanRepo->findByReference('LN12345678');
        $this->assertEquals(Loan::STATE_PAID, $updatedLoan->getState());
    }

    public function testPartialPayment(): void
    {
        $loan = $this->loanRepo->findByReference('LN22345678');
        $this->assertNotNull($loan, 'Test loan should exist');
        
        $partialAmount = '50.00';
        
        $payment = new Payment(
            'Jane',
            'Doe',
            new DateTime(),
            $partialAmount,
            'LN22345678',
            'test_partial_' . time(),
            null,
            null,
            Payment::STATE_PENDING,
            null
        );
        
        $result = $this->processor->process($payment);
        
        $this->assertTrue($result['success']);
        $this->assertEquals(Payment::STATE_ASSIGNED, $result['payment']->getState());
        
        $updatedLoan = $this->loanRepo->findByReference('LN22345678');
        $this->assertEquals(Loan::STATE_ACTIVE, $updatedLoan->getState());
        $this->assertGreaterThan(0, (float)$updatedLoan->getRemainingAmount());
    }

    public function testDuplicatePayment(): void
    {
        $payment1 = new Payment(
            'Test',
            'User',
            new DateTime(),
            '100.00',
            'LN12345678',
            'test_duplicate_' . time(),
            null,
            null,
            Payment::STATE_PENDING,
            null
        );
        
        $result1 = $this->processor->process($payment1);
        $this->assertTrue($result1['success']);
        
        $payment2 = new Payment(
            'Test',
            'User',
            new DateTime(),
            '100.00',
            'LN12345678',
            'test_duplicate_' . time(),
            null,
            null,
            Payment::STATE_PENDING,
            null
        );
        
        $result2 = $this->processor->process($payment2);
        $this->assertFalse($result2['success']);
        $this->assertEquals(PaymentValidator::EXIT_CODE_DUPLICATE, $result2['exitCode']);
    }

    public function testInvalidLoanReference(): void
    {
        $payment = new Payment(
            'Test',
            'User',
            new DateTime(),
            '100.00',
            'LN_INVALID_REF',
            'test_invalid_' . time(),
            null,
            null,
            Payment::STATE_PENDING,
            null
        );
        
        $result = $this->processor->process($payment);
        $this->assertFalse($result['success']);
    }

    public function testOverpayment(): void
    {
        // Use data from CSV: LN55522533 has 70.00 to pay
        // Payment of 200.00 should result in overpayment
        $loan = $this->loanRepo->findByReference('LN55522533');
        $this->assertNotNull($loan, 'Test loan LN55522533 should exist');
        
        $remainingAmount = (float)$loan->getRemainingAmount();
        $overpaymentAmount = $remainingAmount + 50.00; // Pay 50 more than needed
        
        $payment = new Payment(
            'John',
            'Doe',
            new DateTime('2022-12-12 12:12:12'),
            (string)$overpaymentAmount,
            'LN55522533',
            'test_overpay_' . time(),
            null,
            null,
            Payment::STATE_PENDING,
            null
        );
        
        $result = $this->processor->process($payment);
        
        $this->assertTrue($result['success']);
        $this->assertEquals(Payment::STATE_PARTIALLY_ASSIGNED, $result['payment']->getState());
        
        // Check loan is paid
        $updatedLoan = $this->loanRepo->findByReference('LN55522533');
        $this->assertEquals(Loan::STATE_PAID, $updatedLoan->getState());
    }
}
