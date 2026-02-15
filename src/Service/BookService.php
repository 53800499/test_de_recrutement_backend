<?php

namespace App\Service;

use App\DTO\BookDTO;
use App\Entity\Book;
use App\Repository\BookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class BookService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private BookRepository $bookRepository,
        private ValidatorInterface $validator
    ) {
    }

    public function create(BookDTO $bookDTO): Book
    {
        $errors = $this->validator->validate($bookDTO);
        if (count($errors) > 0) {
            throw new \InvalidArgumentException('Validation failed: ' . (string) $errors);
        }

        $book = new Book();
        $book->setTitle($bookDTO->title);
        $book->setAuthor($bookDTO->author);
        $book->setDescription($bookDTO->description);
        $book->setIsbn($bookDTO->isbn);
        $book->setTotalCopies($bookDTO->totalCopies ?? 1);
        $book->setAvailableCopies($bookDTO->availableCopies ?? $bookDTO->totalCopies ?? 1);

        $this->entityManager->persist($book);
        $this->entityManager->flush();

        return $book;
    }

    public function update(Book $book, BookDTO $bookDTO): Book
    {
        $errors = $this->validator->validate($bookDTO);
        if (count($errors) > 0) {
            throw new \InvalidArgumentException('Validation failed: ' . (string) $errors);
        }

        $book->setTitle($bookDTO->title);
        $book->setAuthor($bookDTO->author);
        $book->setDescription($bookDTO->description);
        $book->setIsbn($bookDTO->isbn);

        // Mettre à jour les copies
        $oldTotalCopies = $book->getTotalCopies();
        $newTotalCopies = $bookDTO->totalCopies ?? $oldTotalCopies;
        $book->setTotalCopies($newTotalCopies);

        // Ajuster les copies disponibles
        if ($newTotalCopies > $oldTotalCopies) {
            $book->setAvailableCopies($book->getAvailableCopies() + ($newTotalCopies - $oldTotalCopies));
        } elseif ($newTotalCopies < $oldTotalCopies) {
            $diff = $oldTotalCopies - $newTotalCopies;
            $newAvailable = max(0, $book->getAvailableCopies() - $diff);
            $book->setAvailableCopies($newAvailable);
        }

        if ($bookDTO->availableCopies !== null) {
            $book->setAvailableCopies(min($bookDTO->availableCopies, $newTotalCopies));
        }

        $this->entityManager->flush();

        return $book;
    }

    public function delete(Book $book): void
    {
        $this->entityManager->remove($book);
        $this->entityManager->flush();
    }

    public function findAllPaginated(
        int $page = 1,
        int $limit = 10,
        ?string $search = null,
        ?string $sortBy = 'createdAt',
        ?string $sortOrder = 'DESC'
    ): array {
        return $this->bookRepository->findAllPaginated($page, $limit, $search, $sortBy, $sortOrder);
    }

    public function countAll(?string $search = null): int
    {
        return $this->bookRepository->countAll($search);
    }

    public function serialize(Book $book): array
    {
        return [
            'id' => $book->getId(),
            'title' => $book->getTitle(),
            'author' => $book->getAuthor(),
            'description' => $book->getDescription(),
            'isbn' => $book->getIsbn(),
            'totalCopies' => $book->getTotalCopies(),
            'availableCopies' => $book->getAvailableCopies(),
            'isAvailable' => $book->isAvailable(),
            'createdAt' => $book->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $book->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
