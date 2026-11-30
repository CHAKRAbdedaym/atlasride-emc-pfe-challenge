<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Index(name: 'trip_status', columns: ['status'])]
class Trip
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public User $driver;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public Vehicle $vehicle;
    #[ORM\Column]
    #[Assert\Range(min: 1, max: 8)]
    public int $seats = 3;
    #[ORM\Column(length: 20)]
    public string $status = 'published';
    #[ORM\Column(length: 500)]
    #[Assert\Length(max: 500)]
    public string $description = '';
    #[ORM\OneToMany(mappedBy: 'trip', targetEntity: TripStop::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    public Collection $stops;
    #[ORM\Column(type: 'json', nullable: true)]
    public ?array $geometry = null;
    #[ORM\Column(length: 30)]
    public string $routeSource = 'estimate';
    #[ORM\Column]
    public int $durationSeconds = 0;

    public function __construct()
    {
        $this->stops = new ArrayCollection();
    }

    public function addStop(TripStop $stop): void
    {
        $stop->trip = $this;
        $this->stops->add($stop);
    }

    public function departure(): \DateTimeImmutable
    {
        return $this->stops->first()->departsAt;
    }

    public function arrival(): \DateTimeImmutable
    {
        return $this->stops->last()->departsAt;
    }

    public function totalPrice(): int
    {
        return array_sum($this->stops->map(fn (TripStop $s) => $s->priceToNext)->toArray());
    }
}
