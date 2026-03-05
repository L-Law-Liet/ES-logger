<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\LogDTO;
use App\DTO\SearchCriteriaDTO;
use App\Exception\IndexingException;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Psr\Log\LoggerInterface;

final class LogIndexer implements LogIndexerInterface
{
    private const INDEX_PREFIX = 'logs';

    private const INDEX_MAPPING = [
        'properties' => [
            'timestamp' => [
                'type' => 'date',
                'format' => 'strict_date_optional_time||epoch_millis',
            ],
            'level' => [
                'type' => 'keyword',
            ],
            'service' => [
                'type' => 'keyword',
            ],
            'message' => [
                'type' => 'text',
                'analyzer' => 'standard',
            ],
            'context' => [
                'type' => 'object',
                'enabled' => true,
            ],
            'trace_id' => [
                'type' => 'keyword',
            ],
            'batch_id' => [
                'type' => 'keyword',
            ],
            'indexed_at' => [
                'type' => 'date',
            ],
        ],
    ];

    public function __construct(
        private readonly Client $client,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @throws IndexingException
     */
    public function index(LogDTO $log, string $batchId): string
    {
        $indexName = $this->generateIndexName($log->getService(), $log->getTimestamp());

        $this->ensureIndexExists($indexName);

        $document = [
            'timestamp' => $log->getTimestamp(),
            'level' => $log->getLevel(),
            'service' => $log->getService(),
            'message' => $log->getMessage(),
            'context' => $log->getContext(),
            'trace_id' => $log->getTraceId(),
            'batch_id' => $batchId,
            'indexed_at' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        ];

        try {
            $response = $this->client->index([
                'index' => $indexName,
                'body' => $document,
            ]);

            $documentId = $response['_id'];

            $this->logger->info('Log indexed successfully', [
                'index' => $indexName,
                'document_id' => $documentId,
                'batch_id' => $batchId,
                'service' => $log->getService(),
                'level' => $log->getLevel(),
            ]);

            return $documentId;
        } catch (ClientResponseException $e) {
            $this->logger->error('Failed to index log', [
                'index' => $indexName,
                'batch_id' => $batchId,
                'error' => $e->getMessage(),
            ]);

            throw new IndexingException(
                sprintf('Failed to index log: %s', $e->getMessage()),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * @return array{hits: array, total: int}
     */
    public function search(SearchCriteriaDTO $criteria): array
    {
        $query = $this->buildSearchQuery($criteria);
        $indices = $this->getSearchIndices($criteria);

        try {
            $response = $this->client->search([
                'index' => $indices,
                'body' => [
                    'query' => $query,
                    'sort' => [
                        [$criteria->getSortBy() => ['order' => $criteria->getSortOrder()]],
                    ],
                    'from' => $criteria->getOffset(),
                    'size' => $criteria->getLimit(),
                ],
            ]);

            $hits = [];
            foreach ($response['hits']['hits'] as $hit) {
                $hits[] = array_merge(
                    ['_id' => $hit['_id'], '_index' => $hit['_index']],
                    $hit['_source']
                );
            }

            $total = is_array($response['hits']['total'])
                ? $response['hits']['total']['value']
                : $response['hits']['total'];

            return [
                'hits' => $hits,
                'total' => $total,
            ];
        } catch (ClientResponseException $e) {
            if ($e->getCode() === 404) {
                return ['hits' => [], 'total' => 0];
            }

            $this->logger->error('Search failed', [
                'error' => $e->getMessage(),
                'indices' => $indices,
            ]);

            throw $e;
        }
    }

    private function generateIndexName(string $service, string $timestamp): string
    {
        $date = new \DateTimeImmutable($timestamp);
        $serviceName = $this->normalizeServiceName($service);

        return sprintf(
            '%s-%s-%s',
            self::INDEX_PREFIX,
            $serviceName,
            $date->format('Y.m.d')
        );
    }

    private function normalizeServiceName(string $service): string
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9\-]/', '-', $service));
    }

    private function ensureIndexExists(string $indexName): void
    {
        try {
            $exists = $this->client->indices()->exists(['index' => $indexName]);

            if (!$exists->asBool()) {
                $this->client->indices()->create([
                    'index' => $indexName,
                    'body' => [
                        'mappings' => self::INDEX_MAPPING,
                        'settings' => [
                            'number_of_shards' => 1,
                            'number_of_replicas' => 0,
                        ],
                    ],
                ]);

                $this->logger->info('Created new index', ['index' => $indexName]);
            }
        } catch (ClientResponseException $e) {
            if ($e->getCode() !== 400) {
                throw $e;
            }
        }
    }

    private function buildSearchQuery(SearchCriteriaDTO $criteria): array
    {
        $must = [];
        $filter = [];

        if ($criteria->getService() !== null) {
            $filter[] = ['term' => ['service' => $criteria->getService()]];
        }

        if ($criteria->getLevel() !== null) {
            $filter[] = ['term' => ['level' => $criteria->getLevel()]];
        }

        if ($criteria->getTraceId() !== null) {
            $filter[] = ['term' => ['trace_id' => $criteria->getTraceId()]];
        }

        if ($criteria->getMessage() !== null) {
            $must[] = ['match' => ['message' => $criteria->getMessage()]];
        }

        $range = [];
        if ($criteria->getFrom() !== null) {
            $range['gte'] = $criteria->getFrom();
        }
        if ($criteria->getTo() !== null) {
            $range['lte'] = $criteria->getTo();
        }
        if (!empty($range)) {
            $filter[] = ['range' => ['timestamp' => $range]];
        }

        if (empty($must) && empty($filter)) {
            return ['match_all' => new \stdClass()];
        }

        return [
            'bool' => array_filter([
                'must' => $must ?: null,
                'filter' => $filter ?: null,
            ]),
        ];
    }

    private function getSearchIndices(SearchCriteriaDTO $criteria): string
    {
        if ($criteria->getService() !== null) {
            $serviceName = $this->normalizeServiceName($criteria->getService());
            return sprintf('%s-%s-*', self::INDEX_PREFIX, $serviceName);
        }

        return sprintf('%s-*', self::INDEX_PREFIX);
    }
}
