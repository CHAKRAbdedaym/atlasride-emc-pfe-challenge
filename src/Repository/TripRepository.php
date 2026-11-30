<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Trip;
use Doctrine\ORM\EntityManagerInterface;

final class TripRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function search(?int $from, ?int $to, ?string $date, int $page = 1, ?int $maxPrice = null): array
    {
        $qb = $this->em->createQueryBuilder()->select('DISTINCT t')->from(Trip::class, 't')->join('t.stops', 's')->join('t.stops', 'e')
            ->andWhere('t.status = :status')->setParameter('status', 'published')->andWhere('s.position < e.position')
            ->andWhere('s.departsAt > :now')->setParameter('now', new \DateTimeImmutable());
        // Public booking closes at the first departure, including intermediate boarding.
        $qb->join('t.stops', 'start')->andWhere('start.position = 0')->andWhere('start.departsAt > :now');
        if ($from) {
            $qb->andWhere('IDENTITY(s.city) = :from')->setParameter('from', $from);
        } else {
            $qb->andWhere('s.position = 0');
        }
        if ($to) {
            $qb->andWhere('IDENTITY(e.city) = :to')->setParameter('to', $to);
        } else {
            $qb->andWhere('e.position = (SELECT MAX(terminal.position) FROM App\\Entity\\TripStop terminal WHERE terminal.trip = t)');
        }
        if ($date) {
            $start = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, new \DateTimeZone('Africa/Casablanca'));
            if (!$start || $start->format('Y-m-d') !== $date) {
                throw new \DomainException('Date de recherche invalide.');
            }
            $qb->andWhere('s.departsAt >= :day AND s.departsAt < :end')->setParameter('day', $start->setTimezone(new \DateTimeZone('UTC')))->setParameter('end', $start->modify('+1 day')->setTimezone(new \DateTimeZone('UTC')));
        }
        // Correlated sum is the price for the selected portion in centimes.
        if (null !== $maxPrice && $maxPrice > 0) {
            $qb->andWhere('(SELECT SUM(p.priceToNext) FROM App\\Entity\\TripStop p WHERE p.trip = t AND p.position >= s.position AND p.position < e.position) <= :max')->setParameter('max', $maxPrice);
        }
        $count = (clone $qb)->select('COUNT(DISTINCT t.id)')->getQuery()->getSingleScalarResult();
        $trips = $qb->orderBy('t.id', 'ASC')->setFirstResult((max(1, $page) - 1) * 9)->setMaxResults(9)->getQuery()->getResult();

        return ['trips' => $trips, 'total' => (int) $count, 'pages' => (int) ceil($count / 9)];
    }
}
