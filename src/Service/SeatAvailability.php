<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Trip;

final class SeatAvailability
{
    /** Half-open intervals allow reuse of a seat at an intermediate stop.
     * @param iterable<Booking> $bookings
     *
     * @return array<int,int> segment position => remaining seats
     */
    public function segments(Trip $trip, iterable $bookings): array
    {
        $remaining = array_fill(0, max(0, $trip->stops->count() - 1), $trip->seats);
        foreach ($bookings as $booking) {
            if ('confirmed' !== $booking->status) {
                continue;
            }
            for ($i = $booking->departureStop->position; $i < $booking->arrivalStop->position; ++$i) {
                $remaining[$i] -= $booking->quantity;
            }
        }

        return $remaining;
    }

    public function between(Trip $trip, iterable $bookings, int $from, int $to): int
    {
        if ($from < 0 || $to <= $from || $to >= $trip->stops->count()) {
            throw new \DomainException('Choisissez deux étapes dans le bon ordre.');
        }

        return min(array_slice($this->segments($trip, $bookings), $from, $to - $from));
    }

    public function price(Trip $trip, int $from, int $to, int $quantity = 1): int
    {
        $this->between($trip, [], $from, $to);
        $sum = 0;
        foreach ($trip->stops as $stop) {
            if ($stop->position >= $from && $stop->position < $to) {
                $sum += $stop->priceToNext;
            }
        }

        return $sum * $quantity;
    }
}
