<?php

namespace App\Repository;

use App\Entity\BorrowRequest;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BorrowRequest>
 */
class BorrowRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BorrowRequest::class);
    }

    /**
     * Find borrow requests with pagination and filters
     */
    public function findAllPaginated(
        int $page = 1,
        int $limit = 10,
        ?string $status = null,
        ?int $userId = null
    ): array {
        $offset = ($page - 1) * $limit;
        $qb = $this->createQueryBuilder('br')
            ->leftJoin('br.user', 'u')
            ->leftJoin('br.book', 'b')
            ->addSelect('u', 'b');

        if ($status) {
            $qb->andWhere('br.status = :status')
                ->setParameter('status', $status);
        }

        if ($userId) {
            $qb->andWhere('br.user = :userId')
                ->setParameter('userId', $userId);
        }

        $qb->orderBy('br.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        return $qb->getQuery()->getResult();
    }

    /**
     * Count borrow requests with optional filters
     */
    public function countAll(?string $status = null, ?int $userId = null): int
    {
        $qb = $this->createQueryBuilder('br')
            ->select('COUNT(br.id)');

        if ($status) {
            $qb->andWhere('br.status = :status')
                ->setParameter('status', $status);
        }

        if ($userId) {
            $qb->andWhere('br.user = :userId')
                ->setParameter('userId', $userId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Find pending requests for a book
     */
    public function findPendingByBook(int $bookId): array
    {
        return $this->createQueryBuilder('br')
            ->where('br.book = :bookId')
            ->andWhere('br.status = :status')
            ->setParameter('bookId', $bookId)
            ->setParameter('status', BorrowRequest::STATUS_PENDING)
            ->getQuery()
            ->getResult();
    }
}