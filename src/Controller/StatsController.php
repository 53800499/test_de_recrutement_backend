<?php

namespace App\Controller;

use App\Service\StatsService;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/stats', name: 'api_stats_')]
class StatsController extends AbstractController
{
    public function __construct(
        private StatsService $statsService
    ) {
    }

    #[Route('/books', name: 'books', methods: ['GET'])]
    #[OA\Get(
        path: '/api/stats/books',
        summary: 'Get books statistics',
        description: 'Get statistics about books (total, available, borrowed)',
        tags: ['Statistics'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Books statistics',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'total', type: 'integer'),
                        new OA\Property(property: 'available', type: 'integer'),
                        new OA\Property(property: 'borrowed', type: 'integer'),
                    ]
                )
            ),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function books(): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->json($this->statsService->getBooksStats());
    }

    #[Route('/users', name: 'users', methods: ['GET'])]
    #[OA\Get(
        path: '/api/stats/users',
        summary: 'Get users statistics',
        description: 'Get statistics about users',
        tags: ['Statistics'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Users statistics',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'total', type: 'integer'),
                    ]
                )
            ),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function users(): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->json($this->statsService->getUsersStats());
    }

    #[Route('/borrow-requests', name: 'borrow_requests', methods: ['GET'])]
    #[OA\Get(
        path: '/api/stats/borrow-requests',
        summary: 'Get borrow requests statistics',
        description: 'Get statistics about borrow requests',
        tags: ['Statistics'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Borrow requests statistics',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'total', type: 'integer'),
                        new OA\Property(property: 'pending', type: 'integer'),
                        new OA\Property(property: 'accepted', type: 'integer'),
                        new OA\Property(property: 'refused', type: 'integer'),
                    ]
                )
            ),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function borrowRequests(): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->json($this->statsService->getBorrowRequestsStats());
    }

    #[Route('', name: 'all', methods: ['GET'])]
    #[OA\Get(
        path: '/api/stats',
        summary: 'Get all statistics',
        description: 'Get all statistics (books, users, borrow requests)',
        tags: ['Statistics'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'All statistics'),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function all(): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->json($this->statsService->getAllStats());
    }
}

