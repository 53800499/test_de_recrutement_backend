<?php

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    /**
     * Find books with pagination, search and sorting
     */
    public function findAllPaginated(
        int $page = 1,
        int $limit = 10,
        ?string $search = null,
        ?string $sortBy = 'createdAt',
        ?string $sortOrder = 'DESC'
    ): array {
        $offset = ($page - 1) * $limit;
        $qb = $this->createQueryBuilder('b');

        if ($search) {
            $qb->where('b.title LIKE :search OR b.author LIKE :search OR b.isbn LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        $validSortFields = ['title', 'author', 'createdAt', 'availableCopies'];
        $sortBy = in_array($sortBy, $validSortFields) ? $sortBy : 'createdAt';
        $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

        $qb->orderBy('b.' . $sortBy, $sortOrder)
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        return $qb->getQuery()->getResult();
    }

    /**
     * Count books with optional search
     */
    public function countAll(?string $search = null): int
    {
        $qb = $this->createQueryBuilder('b')
            ->select('COUNT(b.id)');

        if ($search) {
            $qb->where('b.title LIKE :search OR b.author LIKE :search OR b.isbn LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Find available books
     */
    public function findAvailable(): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.availableCopies > 0')
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

