<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Trip;
use App\Entity\Vehicle;
use App\Form\TripType;
use App\Form\VehicleType;
use App\Service\RoutePlanner;
use App\Service\TripPublisher;
use App\Service\TripService;
use App\Service\VehicleService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DriverController extends AbstractController
{
    #[Route('/driver/trips/new', name: 'trip_new', methods: ['GET', 'POST'])]
    #[Route('/driver/trips/{id<\d+>}/edit', name: 'trip_edit', methods: ['GET', 'POST'])]
    public function tripForm(Request $r, EntityManagerInterface $em, TripPublisher $publisher, ?int $id = null): Response
    {
        $trip = $id ? $em->find(Trip::class, $id) : null;
        if ($id && (!$trip || $trip->driver->id !== $this->getUser()->id)) {
            throw $this->createAccessDeniedException();
        }
        $data = $trip ? ['vehicle' => $trip->vehicle, 'seats' => $trip->seats, 'description' => $trip->description, 'stops' => array_map(fn ($s) => ['city' => $s->city, 'departsAt' => $s->departsAt, 'priceToNext' => $s->priceToNext], $trip->stops->toArray())] : ['seats' => 3, 'stops' => [['priceToNext' => 6500], ['priceToNext' => 0]]];
        $form = $this->createForm(TripType::class, $data, ['owner' => $this->getUser()]);
        $form->handleRequest($r);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $t = $publisher->publish($this->getUser(), $form->getData(), $id);
                $this->addFlash('success', 'Trajet enregistré. Bonne route !');

                return $this->redirectToRoute('trip_show', ['id' => $t->id]);
            } catch (\DomainException $e) {
                $form->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('driver/trip_form.html.twig', ['form' => $form, 'editing' => (bool) $id]);
    }

    #[Route('/driver/route', name: 'route_preview', methods: ['POST'])]
    public function route(Request $r, EntityManagerInterface $em, RoutePlanner $planner): JsonResponse
    {
        if (!$this->isCsrfTokenValid('route', $r->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $ids = $r->request->all('cities');
        if (count($ids) < 2 || count($ids) > 8) {
            return $this->json(['error' => 'Choisissez de 2 à 8 villes.'], 422);
        }
        $cities = [];
        foreach ($ids as $id) {
            $c = $em->find(City::class, (int) $id);
            if (!$c) {
                return $this->json(['error' => 'Ville inconnue.'], 422);
            } $cities[] = $c;
        }
        $route = $planner->plan($cities);
        $route['suggestions'] = array_map(fn ($l) => $planner->suggestedPrice($l['distance']), $route['legs']);

        return $this->json($route);
    }

    #[Route('/driver/trips/{id<\d+>}/passengers', name: 'trip_passengers', methods: ['GET'])]
    public function passengers(Trip $trip, EntityManagerInterface $em): Response
    {
        if ($trip->driver->id !== $this->getUser()->id && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('driver/passengers.html.twig', ['trip' => $trip, 'bookings' => $em->getRepository(Booking::class)->findBy(['trip' => $trip])]);
    }

    #[Route('/driver/trips/{id<\d+>}/{action<cancel|complete>}', name: 'trip_transition', methods: ['POST'])]
    public function transition(Trip $trip, string $action, Request $r, TripService $service): Response
    {
        if (!$this->isCsrfTokenValid('trip'.$trip->id, $r->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $service->transition($trip->id, $this->getUser(), $action);
            $this->addFlash('success', 'Le statut du trajet a été mis à jour.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('dashboard');
    }

    #[Route('/driver/vehicles/new', name: 'vehicle_new', methods: ['GET', 'POST'])]
    #[Route('/driver/vehicles/{id<\d+>}/edit', name: 'vehicle_edit', methods: ['GET', 'POST'])]
    public function vehicle(Request $r, EntityManagerInterface $em, VehicleService $vehicles, ?int $id = null): Response
    {
        $vehicle = $id ? $em->find(Vehicle::class, $id) : new Vehicle();
        if (!$vehicle || ($id && $vehicle->owner->id !== $this->getUser()->id)) {
            throw $this->createAccessDeniedException();
        }
        $vehicle->owner = $this->getUser();
        // Vehicle details are immutable once used: avoids changing the promised transport.
        if ($id && $em->getRepository(Trip::class)->count(['vehicle' => $vehicle]) > 0) {
            $this->addFlash('error', 'Ce véhicule est utilisé par un trajet. Ajoutez un nouveau véhicule pour changer ses caractéristiques.');

            return $this->redirectToRoute('dashboard');
        }
        $submitted = clone $vehicle;
        $form = $this->createForm(VehicleType::class, $submitted);
        $form->handleRequest($r);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $vehicles->save($this->getUser(), $submitted, $id);
                $this->addFlash('success', 'Véhicule enregistré.');

                return $this->redirectToRoute('dashboard');
            } catch (\DomainException $e) {
                $form->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('shared/form.html.twig', ['form' => $form, 'title' => $id ? 'Modifier le véhicule' : 'Ajouter votre véhicule', 'eyebrow' => 'Espace conducteur', 'description' => 'La capacité indiquée exclut la place du conducteur.', 'submit' => 'Enregistrer le véhicule']);
    }

    #[Route('/driver/vehicles/{id<\d+>}/delete', name: 'vehicle_delete', methods: ['POST'])]
    public function deleteVehicle(Vehicle $v, Request $r, EntityManagerInterface $em, VehicleService $vehicles): Response
    {
        if ($v->owner->id !== $this->getUser()->id || !$this->isCsrfTokenValid('vehicle'.$v->id, $r->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $vehicles->delete($this->getUser(), $v->id);
            $this->addFlash('success', 'Véhicule supprimé.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('dashboard');
    }
}
