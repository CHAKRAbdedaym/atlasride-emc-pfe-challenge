<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Payment
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\OneToOne(inversedBy: 'payment'), ORM\JoinColumn(nullable: false)]
    public Booking $booking;
    #[ORM\Column]
    public int $amountCents = 0;
    #[ORM\Column(length: 20)]
    public string $status = 'paid';
    #[ORM\Column(length: 36, unique: true)]
    public string $reference;
    public function __construct() { $this->reference = bin2hex(random_bytes(16)); }
}
