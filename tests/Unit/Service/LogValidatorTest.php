<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\DTO\LogDTO;
use App\DTO\SearchCriteriaDTO;
use App\Service\LogValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

class LogValidatorTest extends TestCase
{
    private LogValidator $validator;

    protected function setUp(): void
    {
        $symfonyValidator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();

        $this->validator = new LogValidator($symfonyValidator);
    }

    public function testValidLogReturnsNoErrors(): void
    {
        $log = new LogDTO(
            timestamp: '2026-02-26T10:30:00+00:00',
            level: 'error',
            service: 'auth-service',
            message: 'Authentication failed'
        );

        $errors = $this->validator->validateLog($log);

        $this->assertEmpty($errors);
        $this->assertTrue($this->validator->isValidLog($log));
    }

    public function testInvalidLevelReturnsError(): void
    {
        $log = new LogDTO(
            timestamp: '2026-02-26T10:30:00+00:00',
            level: 'invalid_level',
            service: 'auth-service',
            message: 'Test message'
        );

        $errors = $this->validator->validateLog($log);

        $this->assertNotEmpty($errors);
        $this->assertFalse($this->validator->isValidLog($log));
    }

    public function testEmptyServiceReturnsError(): void
    {
        $log = new LogDTO(
            timestamp: '2026-02-26T10:30:00+00:00',
            level: 'info',
            service: '',
            message: 'Test message'
        );

        $errors = $this->validator->validateLog($log);

        $this->assertNotEmpty($errors);
    }

    public function testEmptyMessageReturnsError(): void
    {
        $log = new LogDTO(
            timestamp: '2026-02-26T10:30:00+00:00',
            level: 'info',
            service: 'test-service',
            message: ''
        );

        $errors = $this->validator->validateLog($log);

        $this->assertNotEmpty($errors);
    }

    public function testValidSearchCriteriaReturnsNoErrors(): void
    {
        $criteria = new SearchCriteriaDTO(
            service: 'auth-service',
            level: 'error',
            from: '2026-02-01T00:00:00+00:00',
            to: '2026-02-28T23:59:59+00:00',
            limit: 50,
            offset: 0
        );

        $errors = $this->validator->validateSearchCriteria($criteria);

        $this->assertEmpty($errors);
        $this->assertTrue($this->validator->isValidSearchCriteria($criteria));
    }

    public function testInvalidSearchLevelReturnsError(): void
    {
        $criteria = new SearchCriteriaDTO(
            level: 'invalid_level'
        );

        $errors = $this->validator->validateSearchCriteria($criteria);

        $this->assertNotEmpty($errors);
        $this->assertFalse($this->validator->isValidSearchCriteria($criteria));
    }

    public function testInvalidSortByReturnsError(): void
    {
        $criteria = new SearchCriteriaDTO(
            sortBy: 'invalid_field'
        );

        $errors = $this->validator->validateSearchCriteria($criteria);

        $this->assertNotEmpty($errors);
    }

    public function testInvalidLimitReturnsError(): void
    {
        $criteria = new SearchCriteriaDTO(
            limit: 5000
        );

        $errors = $this->validator->validateSearchCriteria($criteria);

        $this->assertNotEmpty($errors);
    }

    public function testAllLogLevelsAreValid(): void
    {
        $levels = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

        foreach ($levels as $level) {
            $log = new LogDTO(
                timestamp: '2026-02-26T10:30:00+00:00',
                level: $level,
                service: 'test-service',
                message: 'Test message'
            );

            $this->assertTrue(
                $this->validator->isValidLog($log),
                "Level '$level' should be valid"
            );
        }
    }
}
