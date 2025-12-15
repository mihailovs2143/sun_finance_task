<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Utils\CsvReader;

class CsvReaderTest extends TestCase
{
    private string $testCsvPath;

    protected function setUp(): void
    {
        $this->testCsvPath = __DIR__ . '/test_payments.csv';
        
        $csvContent = <<<CSV
paymentDate,payerName,payerSurname,amount,nationalSecurityNumber,description,paymentReference
20221212121212,John,Doe,100.00,1234567890,LN12345678,ref_001
20221213121212,Jane,Smith,50.00,0987654321,LN22345678,ref_002
CSV;
        
        file_put_contents($this->testCsvPath, $csvContent);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->testCsvPath)) {
            unlink($this->testCsvPath);
        }
    }

    public function testReadCsvWithHeaders(): void
    {
        $reader = new CsvReader($this->testCsvPath);
        
        $this->assertTrue($reader->isValid());
        
        $data = $reader->readWithHeaders();
        
        $this->assertCount(2, $data);
        $this->assertArrayHasKey('paymentDate', $data[0]);
        $this->assertArrayHasKey('payerName', $data[0]);
        $this->assertEquals('John', $data[0]['payerName']);
        $this->assertEquals('100.00', $data[0]['amount']);
        $this->assertEquals('ref_001', $data[0]['paymentReference']);
    }

    public function testInvalidFile(): void
    {
        $reader = new CsvReader('/invalid/path/file.csv');
        
        $this->assertFalse($reader->isValid());
    }

    public function testGetHeaders(): void
    {
        $reader = new CsvReader($this->testCsvPath);
        $headers = $reader->getHeaders();
        
        $expectedHeaders = [
            'paymentDate',
            'payerName',
            'payerSurname',
            'amount',
            'nationalSecurityNumber',
            'description',
            'paymentReference'
        ];
        
        $this->assertEquals($expectedHeaders, $headers);
    }
}
