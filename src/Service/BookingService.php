<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Payment;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;

final class BookingService
{
    public function __construct(private EntityManagerInterface $em, private TripTransaction $transactions, private BookingRepository $bookings, private SeatAvailability $availability)
    {
    }

    public function reserve(int $tripId, User $passenger, int $departureId, int $arrivalId, int $quantity): Booking
    {
        return $this->transactions->run($tripId, function (Trip $trip) use ($passenger, $departureId, $arrivalId, $quantity) {
            if ('published' !== $trip->status || $trip->departure() <= new \DateTimeImmutable()) {
                throw new \DomainException('Ce trajet est fermé aux réservations.');
            }
            if ($trip->driver->id === $passenger->id) {
                throw new \DomainException('Vous ne pouvez pas réserver votre propre trajet.');
            }
            $from = $this->em->find(TripStop::class, $departureId);
            $to = $this->em->find(TripStop::class, $arrivalId);
            if (!$from || !$to || $from->trip->id !== $trip->id || $to->trip->id !== $trip->id || $from->position >= $to->position) {
                throw new \DomainException('Les étapes doivent appartenir au trajet et être dans le bon ordre.');
            }
            if ($quantity < 1 || $quantity > $trip->seats) {
                throw new \DomainException('Nombre de places invalide.');
            }
            if ($this->availability->between($trip, $this->bookings->forTrip($trip), $from->position, $to->position) < $quantity) {
                throw new \DomainException('Il ne reste pas assez de places sur cette portion.');
            }
            $booking = new Booking();
            $booking->trip = $trip;
            $booking->passenger = $passenger;
            $booking->departureStop = $from;
            $booking->arrivalStop = $to;
            $booking->quantity = $quantity;
            $booking->amountCents = $this->availability->price($trip, $from->position, $to->position, $quantity);
            $payment = new Payment();
            $payment->booking = $booking;
            $payment->amountCents = $booking->amountCents;
            $booking->payment = $payment;
            $this->em->persist($booking);

            return $booking;
        });
    }

    public function cancel(int $bookingId, User $actor): void
    {
        $tripId = $this->em->getConnection()->fetchOne('SELECT trip_id FROM booking WHERE id = ?', [$bookingId]);
        if (!$tripId) {
            throw new \DomainException('Réservation introuvable.');
        }
        $this->transactions->run((int) $tripId, function () use ($bookingId, $actor) {
            $booking = $this->em->find(Booking::class, $bookingId);
            $this->em->refresh($booking);
            if ($booking->passenger->id !== $actor->id && !in_array('ROLE_ADMIN', $actor->getRoles(), true)) {
                throw new \DomainException('Cette réservation ne vous appartient pas.');
            }
            if ('confirmed' !== $booking->status || $booking->departureStop->departsAt <= new \DateTimeImmutable()) {
                throw new \DomainException('Annulation impossible après embarquement ou clôture.');
            }
            $this->refund($booking);
        });
    }

    public function refund(Booking $booking): void
    {
        $booking->status = 'cancelled';
        if ($booking->payment) {
            $booking->payment->status = 'refunded';
        }
    }
}
