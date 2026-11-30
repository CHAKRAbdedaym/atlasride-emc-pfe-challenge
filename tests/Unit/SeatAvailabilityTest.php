<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Booking;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Service\SeatAvailability;
use PHPUnit\Framework\TestCase;

final class SeatAvailabilityTest extends TestCase
{
    private function trip(): Trip
    {
        $trip = new Trip();
        $trip->seats = 3;
        for ($i = 0; $i < 4; ++$i) {
            $s = new TripStop();
            $s->position = $i;
            $s->priceToNext = $i < 3 ? 6500 : 0;
            $trip->addStop($s);
        }

        return $trip;
    }

    private function booking(Trip $trip, int $from, int $to, int $quantity): Booking
    {
        $b = new Booking();
        $b->departureStop = $trip->stops->get($from);
        $b->arrivalStop = $trip->stops->get($to);
        $b->quantity = $quantity;

        return $b;
    }

    public function testSeatsAreReusedAtIntermediateStops(): void
    {
        $t = $this->trip();
        $s = new SeatAvailability();
        self::assertSame([0, 0, 3], $s->segments($t, [$this->booking($t, 0, 1, 3), $this->booking($t, 1, 2, 3)]));
        self::assertSame(3, $s->between($t, [$this->booking($t, 0, 2, 3)], 2, 3));
    }

    public function testOverlappingMultiSeatBookingsUseMinimumCapacity(): void
    {
        $t = $this->trip();
        $s = new SeatAvailability();
        $bookings = [$this->booking($t, 0, 2, 2), $this->booking($t, 1, 3, 1)];
        self::assertSame([1, 0, 2], $s->segments($t, $bookings));
        self::assertSame(0, $s->between($t, $bookings, 0, 3));
        self::assertSame(26000, $s->price($t, 0, 2, 2));
    }

    public function testCancelledBookingReleasesCapacity(): void
    {
        $t = $this->trip();
        $b = $this->booking($t, 0, 3, 3);
        $b->status = 'cancelled';
        self::assertSame([3, 3, 3], (new SeatAvailability())->segments($t, [$b]));
    }

    public function testInvalidPortionIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        (new SeatAvailability())->between($this->trip(), [], 2, 1);
    }
}
