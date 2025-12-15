<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

class ApiTest extends TestCase
{
    private string $baseUrl = 'http://localhost:8000';

    public function testCreatePaymentSuccess(): void
    {
        $data = [
            'firstname' => 'Test',
            'lastname' => 'User',
            'paymentDate' => '2022-12-16 15:00:00',
            'amount' => 25.00,
            'description' => 'LN55522533',
            'paymentReference' => 'api_test_' . time() . '_' . rand(1000, 9999),
        ];

        $response = $this->postJson('/api/payment', $data);
        
        $this->assertEquals(201, $response['status']);
        $this->assertTrue($response['data']['success']);
        $this->assertArrayHasKey('payment_id', $response['data']['data']);
    }

    public function testCreatePaymentValidationError(): void
    {
        $data = [
            'firstname' => 'Test',
            'lastname' => 'User',
            'paymentDate' => 'invalid-date',
            'amount' => -10,
            'description' => 'LN55522533',
            'paymentReference' => 'api_test_invalid',
        ];

        $response = $this->postJson('/api/payment', $data);
        
        $this->assertEquals(400, $response['status']);
        $this->assertArrayHasKey('error', $response['data']);
    }

    public function testCreatePaymentDuplicate(): void
    {
        $paymentRef = 'api_test_dup_' . time();
        
        $data = [
            'firstname' => 'Test',
            'lastname' => 'User',
            'paymentDate' => '2022-12-16 15:00:00',
            'amount' => 25.00,
            'description' => 'LN55522533',
            'paymentReference' => $paymentRef,
        ];

        $response1 = $this->postJson('/api/payment', $data);
        $this->assertEquals(201, $response1['status']);

        $response2 = $this->postJson('/api/payment', $data);
        $this->assertEquals(409, $response2['status']);
        $this->assertArrayHasKey('error', $response2['data']);
    }

    public function testInvalidJsonRequest(): void
    {
        $ch = curl_init($this->baseUrl . '/api/payment');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'invalid-json');
        
        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $this->assertEquals(400, $statusCode);
    }

    private function postJson(string $path, array $data): array
    {
        $ch = curl_init($this->baseUrl . $path);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        
        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return [
            'status' => $statusCode,
            'data' => json_decode($response, true) ?? [],
        ];
    }
}
