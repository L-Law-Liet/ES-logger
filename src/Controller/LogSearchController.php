<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\SearchCriteriaDTO;
use App\Service\LogIndexerInterface;
use App\Service\LogValidatorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/logs')]
final class LogSearchController extends AbstractController
{
    public function __construct(
        private readonly LogIndexerInterface $logIndexer,
        private readonly LogValidatorInterface $logValidator,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/search', name: 'logs_search', methods: ['GET', 'POST'])]
    public function search(Request $request): JsonResponse
    {
        try {
            $criteria = $this->extractSearchCriteria($request);

            $validationErrors = $this->logValidator->validateSearchCriteria($criteria);
            if (!empty($validationErrors)) {
                return $this->json([
                    'success' => false,
                    'error' => 'Validation failed',
                    'details' => $validationErrors,
                ], Response::HTTP_BAD_REQUEST);
            }

            $result = $this->logIndexer->search($criteria);

            return $this->json([
                'success' => true,
                'data' => [
                    'logs' => $result['hits'],
                    'total' => $result['total'],
                    'limit' => $criteria->getLimit(),
                    'offset' => $criteria->getOffset(),
                ],
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Search request failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Search failed',
                'message' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/health', name: 'logs_health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json([
            'status' => 'ok',
            'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        ]);
    }

    private function extractSearchCriteria(Request $request): SearchCriteriaDTO
    {
        if ($request->isMethod('POST')) {
            $data = json_decode($request->getContent(), true) ?? [];
        } else {
            $data = $request->query->all();
        }

        return SearchCriteriaDTO::fromArray($data);
    }
}
