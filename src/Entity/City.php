<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class City
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank, Assert\Length(max: 100)]
    public string $name = '';
    #[ORM\Column(type: 'decimal', precision: 10, scale: 7)]
    #[Assert\Range(min: -90, max: 90)]
    public string $latitude = '0';
    #[ORM\Column(type: 'decimal', precision: 10, scale: 7)]
    #[Assert\Range(min: -180, max: 180)]
    public string $longitude = '0';
}
