<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Index(name: 'booking_capacity', columns: ['trip_id', 'status'])]
class Booking
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public Trip $trip;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public User $passenger;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public TripStop $departureStop;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public TripStop $arrivalStop;
    #[ORM\Column]
    #[Assert\Range(min: 1, max: 8)]
    public int $quantity = 1;
    #[ORM\Column]
    public int $amountCents = 0;
    #[ORM\Column(length: 20)]
    public string $status = 'confirmed';
    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $createdAt;
    #[ORM\OneToOne(mappedBy: 'booking', targetEntity: Payment::class, cascade: ['persist'])]
    public ?Payment $payment = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}
