<?php

namespace App\Controller;

use App\DTO\BookDTO;
use App\Entity\Book;
use App\Repository\BookRepository;
use App\Service\BookService;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/books', name: 'api_books_')]
class BookController extends AbstractController
{
    public function __construct(
        private BookService $bookService,
        private BookRepository $bookRepository,
        private SerializerInterface $serializer
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: '/api/books',
        summary: 'List all books',
        description: 'Get a paginated list of books with optional search and sorting',
        tags: ['Books'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', description: 'Page number', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', description: 'Items per page', schema: new OA\Schema(type: 'integer', default: 10)),
            new OA\Parameter(name: 'search', in: 'query', description: 'Search term (title, author, ISBN)', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sortBy', in: 'query', description: 'Sort field', schema: new OA\Schema(type: 'string', enum: ['title', 'author', 'createdAt', 'availableCopies'], default: 'createdAt')),
            new OA\Parameter(name: 'sortOrder', in: 'query', description: 'Sort order', schema: new OA\Schema(type: 'string', enum: ['ASC', 'DESC'], default: 'DESC')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of books',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                        new OA\Property(property: 'total', type: 'integer'),
                        new OA\Property(property: 'page', type: 'integer'),
                        new OA\Property(property: 'limit', type: 'integer'),
                    ]
                )
            ),
        ]
    )]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, min(100, (int) $request->query->get('limit', 10)));
        $search = $request->query->get('search');
        $sortBy = $request->query->get('sortBy', 'createdAt');
        $sortOrder = $request->query->get('sortOrder', 'DESC');

        $books = $this->bookService->findAllPaginated($page, $limit, $search, $sortBy, $sortOrder);
        $total = $this->bookService->countAll($search);

        $booksData = array_map(fn($book) => $this->bookService->serialize($book), $books);

        return $this->json([
            'data' => $booksData,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[OA\Get(
        path: '/api/books/{id}',
        summary: 'Get book details',
        description: 'Get detailed information about a specific book',
        tags: ['Books'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: 'Book ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Book details'),
            new OA\Response(response: 404, description: 'Book not found'),
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $book = $this->bookRepository->find($id);
        if (!$book) {
            return $this->json(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->bookService->serialize($book));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: '/api/books',
        summary: 'Create a new book',
        description: 'Create a new book (Admin only)',
        tags: ['Books'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'The Great Gatsby'),
                    new OA\Property(property: 'author', type: 'string', example: 'F. Scott Fitzgerald'),
                    new OA\Property(property: 'description', type: 'string', example: 'A classic American novel'),
                    new OA\Property(property: 'isbn', type: 'string', example: '978-0-7432-7356-5'),
                    new OA\Property(property: 'totalCopies', type: 'integer', example: 5),
                    new OA\Property(property: 'availableCopies', type: 'integer', example: 5),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Book created successfully'),
            new OA\Response(response: 400, description: 'Validation error'),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $bookDTO = $this->serializer->deserialize($request->getContent(), BookDTO::class, 'json');

        try {
            $book = $this->bookService->create($bookDTO);
            return $this->json([
                'message' => 'Book created successfully',
                'book' => $this->bookService->serialize($book),
            ], Response::HTTP_CREATED);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'], requirements: ['id' => '\d+'])]
    #[OA\Put(
        path: '/api/books/{id}',
        summary: 'Update a book',
        description: 'Update book information (Admin only)',
        tags: ['Books'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: 'Book ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'title', type: 'string'),
                    new OA\Property(property: 'author', type: 'string'),
                    new OA\Property(property: 'description', type: 'string'),
                    new OA\Property(property: 'isbn', type: 'string'),
                    new OA\Property(property: 'totalCopies', type: 'integer'),
                    new OA\Property(property: 'availableCopies', type: 'integer'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Book updated successfully'),
            new OA\Response(response: 400, description: 'Validation error'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Book not found'),
        ]
    )]
    public function update(int $id, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $book = $this->bookRepository->find($id);
        if (!$book) {
            return $this->json(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }

        $bookDTO = $this->serializer->deserialize($request->getContent(), BookDTO::class, 'json');

        try {
            $book = $this->bookService->update($book, $bookDTO);
            return $this->json([
                'message' => 'Book updated successfully',
                'book' => $this->bookService->serialize($book),
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    #[OA\Delete(
        path: '/api/books/{id}',
        summary: 'Delete a book',
        description: 'Delete a book (Admin only)',
        tags: ['Books'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: 'Book ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Book deleted successfully'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Book not found'),
        ]
    )]
    public function delete(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $book = $this->bookRepository->find($id);
        if (!$book) {
            return $this->json(['error' => 'Book not found'], Response::HTTP_NOT_FOUND);
        }

        $this->bookService->delete($book);

        return $this->json(['message' => 'Book deleted successfully']);
    }
}

