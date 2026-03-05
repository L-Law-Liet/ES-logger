<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class LogDTO
{
    public function __construct(
        #[Assert\NotBlank(message: 'Timestamp is required')]
        #[Assert\DateTime(format: \DateTimeInterface::ATOM, message: 'Invalid timestamp format')]
        private string $timestamp,

        #[Assert\NotBlank(message: 'Level is required')]
        #[Assert\Choice(
            choices: ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'],
            message: 'Invalid log level'
        )]
        private string $level,

        #[Assert\NotBlank(message: 'Service name is required')]
        #[Assert\Length(max: 255, maxMessage: 'Service name is too long')]
        private string $service,

        #[Assert\NotBlank(message: 'Message is required')]
        private string $message,

        private array $context = [],

        #[Assert\Length(max: 64, maxMessage: 'Trace ID is too long')]
        private ?string $traceId = null,
    ) {
    }

    public function getTimestamp(): string
    {
        return $this->timestamp;
    }

    public function getLevel(): string
    {
        return $this->level;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public function getTraceId(): ?string
    {
        return $this->traceId;
    }

    public function toArray(): array
    {
        return [
            'timestamp' => $this->timestamp,
            'level' => $this->level,
            'service' => $this->service,
            'message' => $this->message,
            'context' => $this->context,
            'trace_id' => $this->traceId,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            timestamp: $data['timestamp'] ?? '',
            level: $data['level'] ?? '',
            service: $data['service'] ?? '',
            message: $data['message'] ?? '',
            context: $data['context'] ?? [],
            traceId: $data['trace_id'] ?? $data['traceId'] ?? null,
        );
    }
}
