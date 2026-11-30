<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Entity\Vehicle;
use Doctrine\ORM\EntityManagerInterface;

final class TripPublisher
{
    public function __construct(private EntityManagerInterface $em, private RoutePlanner $routes, private TripService $trips)
    {
    }

    public function publish(User $driver, array $data, ?int $editId = null): Trip
    {
        $vehicle = $data['vehicle'];
        $rows = array_values($data['stops']);
        if (!$vehicle instanceof Vehicle || $vehicle->owner->id !== $driver->id || $data['seats'] < 1 || $data['seats'] > $vehicle->seats || count($rows) < 2 || count($rows) > 8) {
            throw new \DomainException('Vérifiez le véhicule, les places et les étapes (2 à 8).');
        }
        $last = null;
        $seen = [];
        foreach ($rows as $i => $row) {
            if (!$row['city'] || !$row['departsAt'] || ($last && $row['departsAt'] <= $last) || (!$last && $row['departsAt'] <= new \DateTimeImmutable()) || in_array($row['city']->id, $seen, true)) {
                throw new \DomainException('Villes distinctes et horaires futurs strictement croissants requis.');
            }
            if ($i < count($rows) - 1 && ($row['priceToNext'] < 1 || $row['priceToNext'] > 500000)) {
                throw new \DomainException('Chaque segment doit coûter entre 0,01 et 5 000 MAD.');
            }
            $seen[] = $row['city']->id;
            $last = $row['departsAt'];
        }
        // Network request outside the transaction/lock.
        $route = $this->routes->plan(array_column($rows, 'city'));
        $apply = function (Trip $trip) use ($data, $rows, $vehicle, $route) {
            $trip->vehicle = $vehicle;
            $trip->seats = $data['seats'];
            $trip->description = $data['description'];
            $trip->geometry = $route['geometry'];
            $trip->routeSource = $route['source'];
            $trip->durationSeconds = array_sum(array_column($route['legs'], 'duration'));
            foreach ($rows as $i => $row) {
                $stop = $trip->stops->get($i);
                if (!$stop) {
                    $stop = new TripStop();
                    $trip->addStop($stop);
                }
                $stop->position = $i;
                $stop->city = $row['city'];
                $stop->departsAt = $row['departsAt']->setTimezone(new \DateTimeZone('UTC'));
                $stop->priceToNext = $i === count($rows) - 1 ? 0 : $row['priceToNext'];
                $stop->distanceToNext = $route['legs'][$i]['distance'] ?? 0;
            }
            foreach ($trip->stops->toArray() as $stop) {
                if ($stop->position >= count($rows)) {
                    $trip->stops->removeElement($stop);
                }
            }
        };

        // Lock order: vehicle first, trip second. Vehicle edits/deletes use the same parent lock.
        return $this->em->wrapInTransaction(function () use ($vehicle, $driver, $data, $editId, $apply) {
            $this->em->refresh($vehicle, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
            if ($vehicle->owner->id !== $driver->id || $data['seats'] > $vehicle->seats) {
                throw new \DomainException('Véhicule ou capacité modifiés. Rechargez le formulaire.');
            }
            if ($editId) {
                $this->trips->edit($editId, $driver, $apply);

                return $this->em->find(Trip::class, $editId);
            }
            $trip = new Trip();
            $trip->driver = $driver;
            $apply($trip);
            $this->em->persist($trip);

            return $trip;
        });
    }
}
