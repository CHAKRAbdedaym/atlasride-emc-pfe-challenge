<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'trip_position', columns: ['trip_id', 'position'])]
#[ORM\Index(name: 'stop_search', columns: ['city_id', 'departs_at'])]
class TripStop
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne(inversedBy: 'stops'), ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Trip $trip;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public City $city;
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    public int $position = 0;
    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $departsAt;
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    public int $priceToNext = 0;
    #[ORM\Column]
    public int $distanceToNext = 0;
}
