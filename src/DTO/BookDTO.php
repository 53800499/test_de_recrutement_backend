<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class BookDTO
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 255)]
    public ?string $title = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 255)]
    public ?string $author = null;

    public ?string $description = null;

    #[Assert\Length(max: 50)]
    public ?string $isbn = null;

    #[Assert\PositiveOrZero]
    public ?int $totalCopies = 1;

    #[Assert\PositiveOrZero]
    public ?int $availableCopies = 1;
}

