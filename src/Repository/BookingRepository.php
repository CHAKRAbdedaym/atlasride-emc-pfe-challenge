<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Booking;
use App\Entity\Trip;
use Doctrine\ORM\EntityManagerInterface;

final class BookingRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** @return list<Booking> */
    public function forTrip(Trip $trip): array
    {
        return $this->em->getRepository(Booking::class)->findBy(['trip' => $trip]);
    }
}
