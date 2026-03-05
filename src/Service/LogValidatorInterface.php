<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\LogDTO;
use App\DTO\SearchCriteriaDTO;

interface LogValidatorInterface
{
    /**
     * @return array<string>
     */
    public function validateLog(LogDTO $log): array;

    /**
     * @return array<string>
     */
    public function validateSearchCriteria(SearchCriteriaDTO $criteria): array;

    public function isValidLog(LogDTO $log): bool;

    public function isValidSearchCriteria(SearchCriteriaDTO $criteria): bool;
}
