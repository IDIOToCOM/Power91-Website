<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ContactMessage
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    public ?string $name = null;

    #[Assert\NotBlank]
    #[Assert\Email]
    public ?string $email = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 10, max: 2000)]
    public ?string $message = null;
}
