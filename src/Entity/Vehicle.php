<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Vehicle
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public User $owner;
    #[ORM\Column(length: 100)]
    #[Assert\NotBlank, Assert\Length(max: 100)]
    public string $model = '';
    #[ORM\Column(length: 40)]
    #[Assert\NotBlank, Assert\Length(max: 40)]
    public string $color = '';
    #[ORM\Column]
    #[Assert\Range(min: 1, max: 8)]
    public int $seats = 3;
}
