<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\LogDTO;
use App\DTO\SearchCriteriaDTO;
use App\Exception\IndexingException;

interface LogIndexerInterface
{
    /**
     * @throws IndexingException
     */
    public function index(LogDTO $log, string $batchId): string;

    /**
     * @return array{hits: array, total: int}
     */
    public function search(SearchCriteriaDTO $criteria): array;
}
