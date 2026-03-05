<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\LogDTO;
use App\DTO\SearchCriteriaDTO;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class LogValidator implements LogValidatorInterface
{
    public function __construct(
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * @return array<string>
     */
    public function validateLog(LogDTO $log): array
    {
        $violations = $this->validator->validate($log);
        $errors = [];

        foreach ($violations as $violation) {
            $errors[] = sprintf(
                '%s: %s',
                $violation->getPropertyPath(),
                $violation->getMessage()
            );
        }

        return $errors;
    }

    /**
     * @return array<string>
     */
    public function validateSearchCriteria(SearchCriteriaDTO $criteria): array
    {
        $violations = $this->validator->validate($criteria);
        $errors = [];

        foreach ($violations as $violation) {
            $errors[] = sprintf(
                '%s: %s',
                $violation->getPropertyPath(),
                $violation->getMessage()
            );
        }

        return $errors;
    }

    public function isValidLog(LogDTO $log): bool
    {
        return count($this->validateLog($log)) === 0;
    }

    public function isValidSearchCriteria(SearchCriteriaDTO $criteria): bool
    {
        return count($this->validateSearchCriteria($criteria)) === 0;
    }
}
