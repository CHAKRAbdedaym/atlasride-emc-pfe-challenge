<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'review_interaction', columns: ['booking_id', 'author_id'])]
class Review
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public Booking $booking;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public User $author;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public User $recipient;
    #[ORM\Column]
    #[Assert\Range(min: 1, max: 5)]
    public int $rating = 5;
    #[ORM\Column(length: 1000)]
    #[Assert\NotBlank, Assert\Length(max: 1000)]
    public string $comment = '';
    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}
