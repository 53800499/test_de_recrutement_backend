<?php

namespace App\Service;

use App\DTO\BorrowRequestDTO;
use App\Entity\BorrowRequest;
use App\Entity\Book;
use App\Entity\User;
use App\Repository\BorrowRequestRepository;
use App\Repository\BookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class BorrowRequestService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private BorrowRequestRepository $borrowRequestRepository,
        private BookRepository $bookRepository,
        private ValidatorInterface $validator
    ) {
    }

    public function create(User $user, BorrowRequestDTO $borrowRequestDTO): BorrowRequest
    {
        $errors = $this->validator->validate($borrowRequestDTO);
        if (count($errors) > 0) {
            throw new \InvalidArgumentException('Validation failed: ' . (string) $errors);
        }

        $book = $this->bookRepository->find($borrowRequestDTO->bookId);
        if (!$book) {
            throw new \RuntimeException('Book not found');
        }

        if (!$book->isAvailable()) {
            throw new \RuntimeException('Book is not available');
        }

        // Vérifier si l'utilisateur a déjà une demande en attente pour ce livre
        $existingRequest = $this->borrowRequestRepository->findOneBy([
            'user' => $user,
            'book' => $book,
            'status' => BorrowRequest::STATUS_PENDING,
        ]);

        if ($existingRequest) {
            throw new \RuntimeException('You already have a pending request for this book');
        }

        $borrowRequest = new BorrowRequest();
        $borrowRequest->setUser($user);
        $borrowRequest->setBook($book);
        $borrowRequest->setStatus(BorrowRequest::STATUS_PENDING);

        $this->entityManager->persist($borrowRequest);
        $this->entityManager->flush();

        return $borrowRequest;
    }

    public function update(BorrowRequest $borrowRequest, BorrowRequestDTO $borrowRequestDTO): BorrowRequest
    {
        if ($borrowRequestDTO->status) {
            $oldStatus = $borrowRequest->getStatus();
            $borrowRequest->setStatus($borrowRequestDTO->status);

            // Mettre à jour la disponibilité du livre lors du changement de statut
            if ($oldStatus === BorrowRequest::STATUS_PENDING) {
                if ($borrowRequestDTO->status === BorrowRequest::STATUS_ACCEPTED) {
                    $book = $borrowRequest->getBook();
                    if ($book->getAvailableCopies() > 0) {
                        $book->setAvailableCopies($book->getAvailableCopies() - 1);
                    }
                }
            } elseif ($oldStatus === BorrowRequest::STATUS_ACCEPTED) {
                if ($borrowRequestDTO->status === BorrowRequest::STATUS_REFUSED) {
                    $book = $borrowRequest->getBook();
                    $book->setAvailableCopies($book->getAvailableCopies() + 1);
                }
            }

            $borrowRequest->setProcessedAt(new \DateTime());
        }

        if ($borrowRequestDTO->adminNote !== null) {
            $borrowRequest->setAdminNote($borrowRequestDTO->adminNote);
        }

        $this->entityManager->flush();

        return $borrowRequest;
    }

    public function delete(BorrowRequest $borrowRequest): void
    {
        // Si la demande a été acceptée, restaurer la disponibilité du livre
        if ($borrowRequest->isAccepted()) {
            $book = $borrowRequest->getBook();
            $book->setAvailableCopies($book->getAvailableCopies() + 1);
        }

        $this->entityManager->remove($borrowRequest);
        $this->entityManager->flush();
    }

    public function findAllPaginated(
        int $page = 1,
        int $limit = 10,
        ?string $status = null,
        ?int $userId = null
    ): array {
        return $this->borrowRequestRepository->findAllPaginated($page, $limit, $status, $userId);
    }

    public function countAll(?string $status = null, ?int $userId = null): int
    {
        return $this->borrowRequestRepository->countAll($status, $userId);
    }

    public function serialize(BorrowRequest $borrowRequest): array
    {
        return [
            'id' => $borrowRequest->getId(),
            'user' => [
                'id' => $borrowRequest->getUser()?->getId(),
                'email' => $borrowRequest->getUser()?->getEmail(),
                'fullName' => $borrowRequest->getUser()?->getFullName(),
            ],
            'book' => [
                'id' => $borrowRequest->getBook()?->getId(),
                'title' => $borrowRequest->getBook()?->getTitle(),
                'author' => $borrowRequest->getBook()?->getAuthor(),
            ],
            'status' => $borrowRequest->getStatus(),
            'requestedAt' => $borrowRequest->getRequestedAt()?->format('Y-m-d H:i:s'),
            'processedAt' => $borrowRequest->getProcessedAt()?->format('Y-m-d H:i:s'),
            'adminNote' => $borrowRequest->getAdminNote(),
            'createdAt' => $borrowRequest->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $borrowRequest->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}

