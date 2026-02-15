<?php

namespace App\Service;

use App\Entity\BorrowRequest;
use App\Repository\BookRepository;
use App\Repository\BorrowRequestRepository;
use App\Repository\UserRepository;

class StatsService
{
    public function __construct(
        private BookRepository $bookRepository,
        private UserRepository $userRepository,
        private BorrowRequestRepository $borrowRequestRepository
    ) {
    }

    public function getBooksStats(): array
    {
        $totalBooks = $this->bookRepository->countAll();
        $availableBooks = count($this->bookRepository->findAvailable());
        $borrowedBooks = $totalBooks - $availableBooks;

        return [
            'total' => $totalBooks,
            'available' => $availableBooks,
            'borrowed' => $borrowedBooks,
        ];
    }

    public function getUsersStats(): array
    {
        $totalUsers = $this->userRepository->countAll();

        return [
            'total' => $totalUsers,
        ];
    }

    public function getBorrowRequestsStats(): array
    {
        $total = $this->borrowRequestRepository->countAll();
        $pending = $this->borrowRequestRepository->countAll(BorrowRequest::STATUS_PENDING);
        $accepted = $this->borrowRequestRepository->countAll(BorrowRequest::STATUS_ACCEPTED);
        $refused = $this->borrowRequestRepository->countAll(BorrowRequest::STATUS_REFUSED);

        return [
            'total' => $total,
            'pending' => $pending,
            'accepted' => $accepted,
            'refused' => $refused,
        ];
    }

    public function getAllStats(): array
    {
        return [
            'books' => $this->getBooksStats(),
            'users' => $this->getUsersStats(),
            'borrowRequests' => $this->getBorrowRequestsStats(),
        ];
    }
}

