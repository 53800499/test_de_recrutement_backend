<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class BorrowRequestDTO
{
    #[Assert\NotBlank]
    #[Assert\Positive]
    public ?int $bookId = null;

    public ?string $status = null;

    public ?string $adminNote = null;
}

