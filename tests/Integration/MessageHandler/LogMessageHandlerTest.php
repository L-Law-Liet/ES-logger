<?php

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler;

use App\DTO\LogDTO;
use App\Exception\IndexingException;
use App\Message\LogMessage;
use App\MessageHandler\LogMessageHandler;
use App\Service\LogIndexerInterface;
use App\Service\LogValidatorInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\RecoverableMessageHandlingException;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

class LogMessageHandlerTest extends TestCase
{
    private LogIndexerInterface&MockObject $logIndexer;
    private LogValidatorInterface&MockObject $logValidator;
    private LoggerInterface&MockObject $logger;
    private LogMessageHandler $handler;

    protected function setUp(): void
    {
        $this->logIndexer = $this->createMock(LogIndexerInterface::class);
        $this->logValidator = $this->createMock(LogValidatorInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->handler = new LogMessageHandler(
            $this->logIndexer,
            $this->logValidator,
            $this->logger,
            maxRetries: 3
        );
    }

    public function testSuccessfulLogProcessing(): void
    {
        $logDTO = $this->createLogDTO();
        $message = $this->createLogMessage($logDTO);

        $this->logValidator
            ->expects($this->once())
            ->method('validateLog')
            ->with($logDTO)
            ->willReturn([]);

        $this->logIndexer
            ->expects($this->once())
            ->method('index')
            ->with($logDTO, 'batch-123')
            ->willReturn('doc-id-456');

        $this->logger
            ->expects($this->exactly(2))
            ->method('info');

        ($this->handler)($message);
    }

    public function testValidationFailureThrowsUnrecoverableException(): void
    {
        $logDTO = $this->createLogDTO();
        $message = $this->createLogMessage($logDTO);

        $this->logValidator
            ->expects($this->once())
            ->method('validateLog')
            ->with($logDTO)
            ->willReturn(['timestamp: Invalid format']);

        $this->logIndexer
            ->expects($this->never())
            ->method('index');

        $this->expectException(UnrecoverableMessageHandlingException::class);
        $this->expectExceptionMessage('Validation failed');

        ($this->handler)($message);
    }

    public function testIndexingFailureThrowsRecoverableException(): void
    {
        $logDTO = $this->createLogDTO();
        $message = $this->createLogMessage($logDTO, retryCount: 0);

        $this->logValidator
            ->expects($this->once())
            ->method('validateLog')
            ->willReturn([]);

        $this->logIndexer
            ->expects($this->once())
            ->method('index')
            ->willThrowException(new IndexingException('ES connection failed'));

        $this->expectException(RecoverableMessageHandlingException::class);

        ($this->handler)($message);
    }

    public function testMaxRetriesExceededThrowsUnrecoverableException(): void
    {
        $logDTO = $this->createLogDTO();
        $message = $this->createLogMessage($logDTO, retryCount: 3);

        $this->logValidator
            ->expects($this->once())
            ->method('validateLog')
            ->willReturn([]);

        $this->logIndexer
            ->expects($this->once())
            ->method('index')
            ->willThrowException(new IndexingException('ES connection failed'));

        $this->expectException(UnrecoverableMessageHandlingException::class);
        $this->expectExceptionMessage('Max retries (3) exceeded');

        ($this->handler)($message);
    }

    public function testUnexpectedExceptionThrowsUnrecoverableException(): void
    {
        $logDTO = $this->createLogDTO();
        $message = $this->createLogMessage($logDTO);

        $this->logValidator
            ->expects($this->once())
            ->method('validateLog')
            ->willReturn([]);

        $this->logIndexer
            ->expects($this->once())
            ->method('index')
            ->willThrowException(new \RuntimeException('Unexpected error'));

        $this->expectException(UnrecoverableMessageHandlingException::class);
        $this->expectExceptionMessage('Unexpected error');

        ($this->handler)($message);
    }

    private function createLogDTO(): LogDTO
    {
        return new LogDTO(
            timestamp: '2026-02-26T10:30:00+00:00',
            level: 'error',
            service: 'auth-service',
            message: 'Authentication failed',
            context: ['user_id' => 123],
            traceId: 'trace-abc-123'
        );
    }

    private function createLogMessage(LogDTO $log, int $retryCount = 0): LogMessage
    {
        return new LogMessage(
            batchId: 'batch-123',
            log: $log,
            publishedAt: '2026-02-26T10:30:05+00:00',
            retryCount: $retryCount,
            metadata: ['source' => 'test']
        );
    }
}
