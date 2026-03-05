<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Exception\IndexingException;
use App\Message\LogMessage;
use App\Service\LogIndexerInterface;
use App\Service\LogValidatorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\RecoverableMessageHandlingException;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler]
final class LogMessageHandler
{
    public function __construct(
        private readonly LogIndexerInterface $logIndexer,
        private readonly LogValidatorInterface $logValidator,
        private readonly LoggerInterface $logger,
        private readonly int $maxRetries = 3,
    ) {
    }

    public function __invoke(LogMessage $message): void
    {
        $batchId = $message->getBatchId();
        $log = $message->getLog();
        $retryCount = $message->getRetryCount();

        $this->logger->info('Processing log message', [
            'batch_id' => $batchId,
            'service' => $log->getService(),
            'level' => $log->getLevel(),
            'retry_count' => $retryCount,
        ]);

        $validationErrors = $this->logValidator->validateLog($log);
        if (!empty($validationErrors)) {
            $this->logger->error('Log validation failed', [
                'batch_id' => $batchId,
                'errors' => $validationErrors,
            ]);

            throw new UnrecoverableMessageHandlingException(
                sprintf('Validation failed: %s', implode(', ', $validationErrors))
            );
        }

        try {
            $documentId = $this->logIndexer->index($log, $batchId);

            $this->logger->info('Log indexed successfully', [
                'batch_id' => $batchId,
                'document_id' => $documentId,
                'service' => $log->getService(),
            ]);
        } catch (IndexingException $e) {
            $this->logger->warning('Indexing failed, will retry', [
                'batch_id' => $batchId,
                'retry_count' => $retryCount,
                'max_retries' => $this->maxRetries,
                'error' => $e->getMessage(),
            ]);

            if ($retryCount >= $this->maxRetries) {
                $this->logger->error('Max retries exceeded, sending to DLQ', [
                    'batch_id' => $batchId,
                    'retry_count' => $retryCount,
                ]);

                throw new UnrecoverableMessageHandlingException(
                    sprintf('Max retries (%d) exceeded: %s', $this->maxRetries, $e->getMessage()),
                    0,
                    $e
                );
            }

            throw new RecoverableMessageHandlingException(
                sprintf('Indexing failed (retry %d/%d): %s', $retryCount + 1, $this->maxRetries, $e->getMessage()),
                0,
                $e
            );
        } catch (\Throwable $e) {
            $this->logger->error('Unexpected error during log processing', [
                'batch_id' => $batchId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw new UnrecoverableMessageHandlingException(
                sprintf('Unexpected error: %s', $e->getMessage()),
                0,
                $e
            );
        }
    }
}
