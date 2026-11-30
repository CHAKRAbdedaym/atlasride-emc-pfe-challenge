<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Trip;
use App\Entity\User;
use App\Entity\Vehicle;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class VehicleService
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function save(User $actor, Vehicle $submitted, ?int $id = null): Vehicle
    {
        return $this->em->wrapInTransaction(function () use ($actor, $submitted, $id) {
            $v = $id ? $this->em->find(Vehicle::class, $id, LockMode::PESSIMISTIC_WRITE) : new Vehicle();
            if (!$v || ($id && $v->owner->id !== $actor->id && !in_array('ROLE_ADMIN', $actor->getRoles(), true))) {
                throw new \DomainException('Véhicule non autorisé.');
            }
            if ($id) {
                $this->em->refresh($v, LockMode::PESSIMISTIC_WRITE);
            }
            if ($id && $this->em->getRepository(Trip::class)->count(['vehicle' => $v])) {
                throw new \DomainException('Un véhicule utilisé par un trajet est figé. Ajoutez-en un nouveau.');
            }
            if (!$id) {
                $v->owner = $actor;
            }
            $v->model = $submitted->model;
            $v->color = $submitted->color;
            $v->seats = $submitted->seats;
            $this->em->persist($v);

            return $v;
        });
    }

    public function delete(User $actor, int $id): void
    {
        $this->em->wrapInTransaction(function () use ($actor, $id) {
            $v = $this->em->find(Vehicle::class, $id, LockMode::PESSIMISTIC_WRITE);
            if (!$v || ($v->owner->id !== $actor->id && !in_array('ROLE_ADMIN', $actor->getRoles(), true))) {
                throw new \DomainException('Véhicule non autorisé.');
            }
            if ($this->em->getRepository(Trip::class)->count(['vehicle' => $v])) {
                throw new \DomainException('Un véhicule utilisé reste dans l’historique.');
            }
            $this->em->remove($v);
        });
    }
}
