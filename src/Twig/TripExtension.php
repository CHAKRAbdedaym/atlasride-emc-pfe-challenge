<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\Trip;
use App\Repository\BookingRepository;
use App\Service\SeatAvailability;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class TripExtension extends AbstractExtension
{
    public function __construct(private BookingRepository $bookings, private SeatAvailability $seats)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('available_seats', [$this, 'available'])];
    }

    public function available(Trip $trip, int $from, int $to): int
    {
        return $this->seats->between($trip, $this->bookings->forTrip($trip), $from, $to);
    }
}
