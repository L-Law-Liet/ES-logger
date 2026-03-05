<?php

declare(strict_types=1);

namespace App\Tests\Integration\Controller;

use App\Service\LogIndexerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class LogSearchControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    private function mockLogIndexer(array $searchResult): void
    {
        $mockLogIndexer = $this->createMock(LogIndexerInterface::class);
        $mockLogIndexer
            ->method('search')
            ->willReturn($searchResult);

        static::getContainer()->set(LogIndexerInterface::class, $mockLogIndexer);
    }

    private function mockLogIndexerWithException(\Throwable $exception): void
    {
        $mockLogIndexer = $this->createMock(LogIndexerInterface::class);
        $mockLogIndexer
            ->method('search')
            ->willThrowException($exception);

        static::getContainer()->set(LogIndexerInterface::class, $mockLogIndexer);
    }

    public function testSearchReturnsSuccessfulResponse(): void
    {
        $this->mockLogIndexer([
            'hits' => [
                [
                    '_id' => 'doc-1',
                    '_index' => 'logs-auth-service-2026.02.26',
                    'timestamp' => '2026-02-26T10:30:00+00:00',
                    'level' => 'error',
                    'service' => 'auth-service',
                    'message' => 'Authentication failed',
                ],
            ],
            'total' => 1,
        ]);

        $this->client->request('GET', '/api/logs/search', [
            'service' => 'auth-service',
            'level' => 'error',
        ]);

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertCount(1, $data['data']['logs']);
        $this->assertEquals(1, $data['data']['total']);
    }

    public function testSearchWithPostRequest(): void
    {
        $this->mockLogIndexer(['hits' => [], 'total' => 0]);

        $this->client->request(
            'POST',
            '/api/logs/search',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'service' => 'payment-service',
                'level' => 'warning',
                'from' => '2026-02-01T00:00:00+00:00',
                'to' => '2026-02-28T23:59:59+00:00',
            ])
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
    }

    public function testSearchWithInvalidLevel(): void
    {
        $this->client->request('GET', '/api/logs/search', [
            'level' => 'invalid_level',
        ]);

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_BAD_REQUEST, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertEquals('Validation failed', $data['error']);
    }

    public function testSearchWithPagination(): void
    {
        $this->mockLogIndexer(['hits' => [], 'total' => 500]);

        $this->client->request('GET', '/api/logs/search', [
            'limit' => 50,
            'offset' => 100,
        ]);

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertEquals(50, $data['data']['limit']);
        $this->assertEquals(100, $data['data']['offset']);
    }

    public function testSearchWithSorting(): void
    {
        $this->mockLogIndexer(['hits' => [], 'total' => 0]);

        $this->client->request('GET', '/api/logs/search', [
            'sort_by' => 'level',
            'sort_order' => 'asc',
        ]);

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
    }

    public function testHealthEndpoint(): void
    {
        $this->client->request('GET', '/api/logs/health');

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertEquals('ok', $data['status']);
        $this->assertArrayHasKey('timestamp', $data);
    }

    public function testSearchHandlesElasticsearchError(): void
    {
        $this->mockLogIndexerWithException(new \RuntimeException('Elasticsearch unavailable'));

        $this->client->request('GET', '/api/logs/search');

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertEquals('Search failed', $data['error']);
    }

    public function testSearchByTraceId(): void
    {
        $this->mockLogIndexer([
            'hits' => [
                [
                    '_id' => 'doc-1',
                    'trace_id' => 'trace-abc-123',
                ],
                [
                    '_id' => 'doc-2',
                    'trace_id' => 'trace-abc-123',
                ],
            ],
            'total' => 2,
        ]);

        $this->client->request('GET', '/api/logs/search', [
            'trace_id' => 'trace-abc-123',
        ]);

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertEquals(2, $data['data']['total']);
    }
}
