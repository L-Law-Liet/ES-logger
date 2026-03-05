<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class SearchCriteriaDTO
{
    public function __construct(
        #[Assert\Length(max: 255)]
        private ?string $service = null,

        #[Assert\Choice(
            choices: ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'],
            message: 'Invalid log level'
        )]
        private ?string $level = null,

        #[Assert\DateTime(format: \DateTimeInterface::ATOM)]
        private ?string $from = null,

        #[Assert\DateTime(format: \DateTimeInterface::ATOM)]
        private ?string $to = null,

        private ?string $message = null,

        #[Assert\Length(max: 64)]
        private ?string $traceId = null,

        #[Assert\Choice(choices: ['timestamp', 'level', 'service'])]
        private string $sortBy = 'timestamp',

        #[Assert\Choice(choices: ['asc', 'desc'])]
        private string $sortOrder = 'desc',

        #[Assert\Range(min: 1, max: 1000)]
        private int $limit = 100,

        #[Assert\Range(min: 0)]
        private int $offset = 0,
    ) {
    }

    public function getService(): ?string
    {
        return $this->service;
    }

    public function getLevel(): ?string
    {
        return $this->level;
    }

    public function getFrom(): ?string
    {
        return $this->from;
    }

    public function getTo(): ?string
    {
        return $this->to;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getTraceId(): ?string
    {
        return $this->traceId;
    }

    public function getSortBy(): string
    {
        return $this->sortBy;
    }

    public function getSortOrder(): string
    {
        return $this->sortOrder;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    public function getOffset(): int
    {
        return $this->offset;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            service: $data['service'] ?? null,
            level: $data['level'] ?? null,
            from: $data['from'] ?? null,
            to: $data['to'] ?? null,
            message: $data['message'] ?? null,
            traceId: $data['trace_id'] ?? $data['traceId'] ?? null,
            sortBy: $data['sort_by'] ?? $data['sortBy'] ?? 'timestamp',
            sortOrder: $data['sort_order'] ?? $data['sortOrder'] ?? 'desc',
            limit: isset($data['limit']) ? (int) $data['limit'] : 100,
            offset: isset($data['offset']) ? (int) $data['offset'] : 0,
        );
    }
}
