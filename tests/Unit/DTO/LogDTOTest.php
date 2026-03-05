<?php

declare(strict_types=1);

namespace App\Tests\Unit\DTO;

use App\DTO\LogDTO;
use PHPUnit\Framework\TestCase;

class LogDTOTest extends TestCase
{
    public function testCreateLogDTO(): void
    {
        $log = new LogDTO(
            timestamp: '2026-02-26T10:30:00+00:00',
            level: 'error',
            service: 'auth-service',
            message: 'Authentication failed',
            context: ['user_id' => 123],
            traceId: 'trace-abc-123'
        );

        $this->assertEquals('2026-02-26T10:30:00+00:00', $log->getTimestamp());
        $this->assertEquals('error', $log->getLevel());
        $this->assertEquals('auth-service', $log->getService());
        $this->assertEquals('Authentication failed', $log->getMessage());
        $this->assertEquals(['user_id' => 123], $log->getContext());
        $this->assertEquals('trace-abc-123', $log->getTraceId());
    }

    public function testToArray(): void
    {
        $log = new LogDTO(
            timestamp: '2026-02-26T10:30:00+00:00',
            level: 'info',
            service: 'user-service',
            message: 'User created',
            context: ['email' => 'test@example.com'],
            traceId: 'trace-xyz-789'
        );

        $array = $log->toArray();

        $this->assertEquals([
            'timestamp' => '2026-02-26T10:30:00+00:00',
            'level' => 'info',
            'service' => 'user-service',
            'message' => 'User created',
            'context' => ['email' => 'test@example.com'],
            'trace_id' => 'trace-xyz-789',
        ], $array);
    }

    public function testFromArray(): void
    {
        $data = [
            'timestamp' => '2026-02-26T10:30:00+00:00',
            'level' => 'warning',
            'service' => 'payment-service',
            'message' => 'Payment retry',
            'context' => ['amount' => 100.50],
            'trace_id' => 'trace-pay-456',
        ];

        $log = LogDTO::fromArray($data);

        $this->assertEquals('2026-02-26T10:30:00+00:00', $log->getTimestamp());
        $this->assertEquals('warning', $log->getLevel());
        $this->assertEquals('payment-service', $log->getService());
        $this->assertEquals('Payment retry', $log->getMessage());
        $this->assertEquals(['amount' => 100.50], $log->getContext());
        $this->assertEquals('trace-pay-456', $log->getTraceId());
    }

    public function testFromArrayWithCamelCaseTraceId(): void
    {
        $data = [
            'timestamp' => '2026-02-26T10:30:00+00:00',
            'level' => 'debug',
            'service' => 'api-gateway',
            'message' => 'Request received',
            'traceId' => 'trace-camel-case',
        ];

        $log = LogDTO::fromArray($data);

        $this->assertEquals('trace-camel-case', $log->getTraceId());
    }

    public function testFromArrayWithMissingOptionalFields(): void
    {
        $data = [
            'timestamp' => '2026-02-26T10:30:00+00:00',
            'level' => 'info',
            'service' => 'test-service',
            'message' => 'Test message',
        ];

        $log = LogDTO::fromArray($data);

        $this->assertEquals([], $log->getContext());
        $this->assertNull($log->getTraceId());
    }
}
