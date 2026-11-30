<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Trip;
use App\Entity\User;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;

final class TripService
{
    public function __construct(private EntityManagerInterface $em, private TripTransaction $transactions, private BookingRepository $bookings, private BookingService $bookingService)
    {
    }

    public function transition(int $id, User $actor, string $action): void
    {
        $this->transactions->run($id, function (Trip $trip) use ($actor, $action) {
            if ($trip->driver->id !== $actor->id && !in_array('ROLE_ADMIN', $actor->getRoles(), true)) {
                throw new \DomainException('Vous ne gérez pas ce trajet.');
            }
            if ('published' !== $trip->status) {
                throw new \DomainException('Ce trajet est déjà clôturé.');
            }
            if ('cancel' === $action) {
                if ($trip->departure() <= new \DateTimeImmutable()) {
                    throw new \DomainException('Le départ a déjà eu lieu.');
                }
                $trip->status = 'cancelled';
                foreach ($this->bookings->forTrip($trip) as $booking) {
                    if ('confirmed' === $booking->status) {
                        $this->bookingService->refund($booking);
                    }
                }
            } elseif ('complete' === $action) {
                if ($trip->arrival() > new \DateTimeImmutable()) {
                    throw new \DomainException("Attendez l'arrivée prévue pour terminer le trajet.");
                }
                $trip->status = 'completed';
                foreach ($this->bookings->forTrip($trip) as $booking) {
                    if ('confirmed' === $booking->status) {
                        $booking->status = 'completed';
                    }
                }
            } else {
                throw new \DomainException('Action inconnue.');
            }
        });
    }

    public function edit(int $id, User $actor, callable $apply): void
    {
        $this->transactions->run($id, function (Trip $trip) use ($actor, $apply) {
            if ($trip->driver->id !== $actor->id || 'published' !== $trip->status || $trip->departure() <= new \DateTimeImmutable()) {
                throw new \DomainException('Modification non autorisée.');
            }
            if ($this->bookings->forTrip($trip)) {
                throw new \DomainException('Les réservations figent ce trajet. Annulez-le et publiez-en un nouveau.');
            }
            $apply($trip);
        });
    }
}
