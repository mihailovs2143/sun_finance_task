<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Validators\PaymentValidator;

class PaymentValidatorTest extends TestCase
{
    private PaymentValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new PaymentValidator();
    }

    public function testValidPaymentData(): void
    {
        $data = [
            'firstname' => 'John',
            'lastname' => 'Doe',
            'amount' => 100.00,
            'paymentDate' => '2022-12-12 10:00:00',
            'description' => 'LN12345678',
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
        $this->assertEquals(PaymentValidator::EXIT_CODE_SUCCESS, $result['exitCode']);
    }

    public function testNegativeAmount(): void
    {
        $data = [
            'firstname' => 'John',
            'lastname' => 'Doe',
            'amount' => -50.00,
            'paymentDate' => '2022-12-12 10:00:00',
            'description' => 'LN12345678',
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertContains('Amount must be a positive number', $result['errors']);
        $this->assertEquals(PaymentValidator::EXIT_CODE_NEGATIVE_AMOUNT, $result['exitCode']);
    }

    public function testInvalidDate(): void
    {
        $data = [
            'firstname' => 'John',
            'lastname' => 'Doe',
            'amount' => 100.00,
            'paymentDate' => 'invalid-date',
            'description' => 'LN12345678',
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertContains('Invalid payment date format', $result['errors']);
        $this->assertEquals(PaymentValidator::EXIT_CODE_INVALID_DATE, $result['exitCode']);
    }

    public function testMultipleDateFormats(): void
    {
        $formats = [
            '2022-12-12 10:00:00',
            '20221212100000',
            '2022-12-12',
            'Wed, 14 Dec 2022 11:20:45 +0000',
        ];
        
        foreach ($formats as $format) {
            $data = [
                'firstname' => 'John',
                'lastname' => 'Doe',
                'amount' => 100.00,
                'paymentDate' => $format,
                'description' => 'LN12345678',
            ];
            
            $result = $this->validator->validate($data);
            $this->assertTrue($result['valid'], "Format '{$format}' should be valid");
        }
    }

    public function testMissingRequiredFields(): void
    {
        $data = [
            'firstname' => 'John',
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
    }
}
