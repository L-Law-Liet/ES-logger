<?php

declare(strict_types=1);

namespace App\Message;

use App\DTO\LogDTO;

final class LogMessage
{
    public function __construct(
        private string $batchId,
        private LogDTO $log,
        private string $publishedAt,
        private int $retryCount = 0,
        private array $metadata = [],
    ) {
    }

    public function getBatchId(): string
    {
        return $this->batchId;
    }

    public function getLog(): LogDTO
    {
        return $this->log;
    }

    public function getPublishedAt(): string
    {
        return $this->publishedAt;
    }

    public function getRetryCount(): int
    {
        return $this->retryCount;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function withIncrementedRetryCount(): self
    {
        return new self(
            batchId: $this->batchId,
            log: $this->log,
            publishedAt: $this->publishedAt,
            retryCount: $this->retryCount + 1,
            metadata: $this->metadata,
        );
    }

    public function toArray(): array
    {
        return [
            'batch_id' => $this->batchId,
            'log' => $this->log->toArray(),
            'published_at' => $this->publishedAt,
            'retry_count' => $this->retryCount,
            'metadata' => $this->metadata,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            batchId: $data['batch_id'] ?? $data['batchId'] ?? '',
            log: LogDTO::fromArray($data['log'] ?? []),
            publishedAt: $data['published_at'] ?? $data['publishedAt'] ?? '',
            retryCount: $data['retry_count'] ?? $data['retryCount'] ?? 0,
            metadata: $data['metadata'] ?? [],
        );
    }
}
