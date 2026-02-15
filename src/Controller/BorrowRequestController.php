<?php

namespace App\Controller;

use App\DTO\BorrowRequestDTO;
use App\Entity\BorrowRequest;
use App\Entity\User;
use App\Repository\BorrowRequestRepository;
use App\Service\BorrowRequestService;
use Nelmio\ApiDocBundle\Annotation\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/borrow-requests', name: 'api_borrow_requests_')]
class BorrowRequestController extends AbstractController
{
    public function __construct(
        private BorrowRequestService $borrowRequestService,
        private BorrowRequestRepository $borrowRequestRepository,
        private SerializerInterface $serializer
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: '/api/borrow-requests',
        summary: 'List borrow requests',
        description: 'Get a paginated list of borrow requests (Admin sees all, User sees only their own)',
        tags: ['Borrow Requests'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 10)),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['pending', 'accepted', 'refused'])),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of borrow requests'),
        ]
    )]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, min(100, (int) $request->query->get('limit', 10)));
        $status = $request->query->get('status');

        $user = $this->getUser();
        $userId = $this->isGranted('ROLE_ADMIN') ? null : ($user ? $user->getId() : null);

        $borrowRequests = $this->borrowRequestService->findAllPaginated($page, $limit, $status, $userId);
        $total = $this->borrowRequestService->countAll($status, $userId);

        $requestsData = array_map(
            fn($request) => $this->borrowRequestService->serialize($request),
            $borrowRequests
        );

        return $this->json([
            'data' => $requestsData,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[OA\Get(
        path: '/api/borrow-requests/{id}',
        summary: 'Get borrow request details',
        description: 'Get detailed information about a specific borrow request',
        tags: ['Borrow Requests'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Borrow request details'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Borrow request not found'),
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $borrowRequest = $this->borrowRequestRepository->find($id);
        if (!$borrowRequest) {
            return $this->json(['error' => 'Borrow request not found'], Response::HTTP_NOT_FOUND);
        }

        // Les utilisateurs ne peuvent voir que leurs propres demandes, les admins voient tout
        $user = $this->getUser();
        if (!$this->isGranted('ROLE_ADMIN') && $borrowRequest->getUser() !== $user) {
            return $this->json(['error' => 'Access denied'], Response::HTTP_FORBIDDEN);
        }

        return $this->json($this->borrowRequestService->serialize($borrowRequest));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: '/api/borrow-requests',
        summary: 'Create a borrow request',
        description: 'Create a new borrow request (User only)',
        tags: ['Borrow Requests'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'bookId', type: 'integer', example: 1),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Borrow request created successfully'),
            new OA\Response(response: 400, description: 'Validation error or book not available'),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function create(Request $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'User not authenticated'], Response::HTTP_UNAUTHORIZED);
        }

        $borrowRequestDTO = $this->serializer->deserialize($request->getContent(), BorrowRequestDTO::class, 'json');

        try {
            $borrowRequest = $this->borrowRequestService->create($user, $borrowRequestDTO);
            return $this->json([
                'message' => 'Borrow request created successfully',
                'borrowRequest' => $this->borrowRequestService->serialize($borrowRequest),
            ], Response::HTTP_CREATED);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'], requirements: ['id' => '\d+'])]
    #[OA\Put(
        path: '/api/borrow-requests/{id}',
        summary: 'Update a borrow request',
        description: 'Accept or refuse a borrow request (Admin only)',
        tags: ['Borrow Requests'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['pending', 'accepted', 'refused']),
                    new OA\Property(property: 'adminNote', type: 'string'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Borrow request updated successfully'),
            new OA\Response(response: 400, description: 'Validation error'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Borrow request not found'),
        ]
    )]
    public function update(int $id, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $borrowRequest = $this->borrowRequestRepository->find($id);
        if (!$borrowRequest) {
            return $this->json(['error' => 'Borrow request not found'], Response::HTTP_NOT_FOUND);
        }

        $borrowRequestDTO = $this->serializer->deserialize($request->getContent(), BorrowRequestDTO::class, 'json');

        try {
            $borrowRequest = $this->borrowRequestService->update($borrowRequest, $borrowRequestDTO);
            return $this->json([
                'message' => 'Borrow request updated successfully',
                'borrowRequest' => $this->borrowRequestService->serialize($borrowRequest),
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    #[OA\Delete(
        path: '/api/borrow-requests/{id}',
        summary: 'Delete a borrow request',
        description: 'Delete a borrow request (Admin only)',
        tags: ['Borrow Requests'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Borrow request deleted successfully'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Borrow request not found'),
        ]
    )]
    public function delete(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $borrowRequest = $this->borrowRequestRepository->find($id);
        if (!$borrowRequest) {
            return $this->json(['error' => 'Borrow request not found'], Response::HTTP_NOT_FOUND);
        }

        $this->borrowRequestService->delete($borrowRequest);

        return $this->json(['message' => 'Borrow request deleted successfully']);
    }
}

