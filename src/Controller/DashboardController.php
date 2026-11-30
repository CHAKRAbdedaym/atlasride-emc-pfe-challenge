<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Trip;
use App\Entity\Vehicle;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'dashboard', methods: ['GET'])]
    public function index(Request $r, EntityManagerInterface $em): Response
    {
        $u = $this->getUser();
        $page = max(1, $r->query->getInt('page', 1));
        $criteria = ['passenger' => $u];
        $bookings = $em->getRepository(Booking::class)->findBy($criteria, ['createdAt' => 'DESC'], 10, ($page - 1) * 10);
        $trips = $em->getRepository(Trip::class)->findBy(['driver' => $u], ['id' => 'DESC'], 10, ($page - 1) * 10);
        $all = $em->getRepository(Booking::class)->findBy($criteria);

        return $this->render('dashboard/index.html.twig', ['bookings' => $bookings, 'trips' => $trips, 'vehicles' => $em->getRepository(Vehicle::class)->findBy(['owner' => $u]), 'upcoming' => count(array_filter($all, fn (Booking $b) => 'confirmed' === $b->status && $b->departureStop->departsAt > new \DateTimeImmutable())), 'completed' => count(array_filter($all, fn (Booking $b) => 'completed' === $b->status)), 'page' => $page, 'pages' => (int) ceil(max(count($all), $em->getRepository(Trip::class)->count(['driver' => $u])) / 10)]);
    }

    #[Route('/profile/edit', name: 'profile_edit', methods: ['GET', 'POST'])]
    public function profile(Request $r, EntityManagerInterface $em): Response
    {
        $u = $this->getUser();
        $form = $this->createFormBuilder(['name' => $u->name])->add('name', TextType::class, ['label' => 'Nom affiché', 'constraints' => [new Assert\Length(min: 2, max: 100), new Assert\NotBlank()]])->getForm();
        $form->handleRequest($r);
        if ($form->isSubmitted() && $form->isValid()) {
            $u->name = $form->get('name')->getData();
            $em->flush();
            $this->addFlash('success', 'Profil enregistré.');

            return $this->redirectToRoute('dashboard');
        }

        return $this->render('shared/form.html.twig', ['form' => $form, 'title' => 'Votre profil', 'eyebrow' => 'Mon compte', 'description' => 'Votre nom est visible par les autres membres.', 'submit' => 'Enregistrer']);
    }
}
