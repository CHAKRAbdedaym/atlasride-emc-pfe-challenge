<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Trip;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/** Every write affecting a trip or its bookings must acquire this parent lock first. */
final class TripTransaction
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function run(int $tripId, callable $operation): mixed
    {
        return $this->em->wrapInTransaction(function () use ($tripId, $operation) {
            $trip = $this->em->find(Trip::class, $tripId, LockMode::PESSIMISTIC_WRITE);
            if (!$trip) {
                throw new \DomainException('Trajet introuvable.');
            }
            // Refresh entities already managed by controllers, under the acquired lock.
            $this->em->refresh($trip, LockMode::PESSIMISTIC_WRITE);

            return $operation($trip);
        });
    }
}
