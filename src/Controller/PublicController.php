<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\City;
use App\Entity\Review;
use App\Entity\Trip;
use App\Entity\User;
use App\Repository\BookingRepository;
use App\Repository\TripRepository;
use App\Service\SeatAvailability;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PublicController extends AbstractController
{
    #[Route('/health', name: 'health', methods: ['GET'])]
    public function health(EntityManagerInterface $em): JsonResponse
    {
        $em->getConnection()->executeQuery('SELECT 1');

        return $this->json(['status' => 'ok']);
    }

    #[Route('/', name: 'home', methods: ['GET'])]
    public function home(EntityManagerInterface $em, TripRepository $trips): Response
    {
        return $this->render('public/home.html.twig', ['cities' => $em->getRepository(City::class)->findBy([], ['name' => 'ASC']), 'trips' => array_slice($trips->search(null, null, null)['trips'], 0, 3)]);
    }

    #[Route('/trajets', name: 'search', methods: ['GET'])]
    public function search(Request $r, EntityManagerInterface $em, TripRepository $trips): Response
    {
        $page = max(1, $r->query->getInt('page', 1));
        $from = $r->query->getInt('from') ?: null;
        $to = $r->query->getInt('to') ?: null;
        $date = $r->query->getString('date') ?: null;
        try {
            $results = $trips->search($from, $to, $date, $page, $r->query->getInt('max_price') * 100 ?: null);
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
            $results = ['trips' => [], 'pages' => 0, 'total' => 0];
        }

        return $this->render('public/search.html.twig', $results + ['cities' => $em->getRepository(City::class)->findBy([], ['name' => 'ASC']), 'page' => $page]);
    }

    #[Route('/trajets/{id<\d+>}', name: 'trip_show', methods: ['GET'])]
    public function trip(Trip $trip, BookingRepository $bookings, SeatAvailability $seats, EntityManagerInterface $em): Response
    {
        $reviews = $em->getRepository(Review::class)->findBy(['recipient' => $trip->driver], ['createdAt' => 'DESC'], 5);

        return $this->render('public/trip.html.twig', ['trip' => $trip, 'remaining' => $seats->segments($trip, $bookings->forTrip($trip)), 'reviews' => $reviews]);
    }

    #[Route('/membres/{id<\d+>}', name: 'member', methods: ['GET'])]
    public function member(User $user, EntityManagerInterface $em): Response
    {
        $reviews = $em->getRepository(Review::class)->findBy(['recipient' => $user], ['createdAt' => 'DESC']);

        return $this->render('public/member.html.twig', ['member' => $user, 'reviews' => $reviews, 'rating' => count($reviews) ? array_sum(array_map(fn ($r) => $r->rating, $reviews)) / count($reviews) : null]);
    }
}
