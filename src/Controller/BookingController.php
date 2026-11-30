<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Review;
use App\Entity\Trip;
use App\Entity\User;
use App\Service\BookingService;
use App\Service\ReviewService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

final class BookingController extends AbstractController
{
    #[Route('/booking/reserve/{id<\d+>}', name: 'booking_reserve', methods: ['POST'])]
    public function reserve(Trip $trip, Request $r, BookingService $service): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$this->isCsrfTokenValid('reserve'.$trip->id, $r->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Formulaire expiré.');
        }
        try {
            $b = $service->reserve($trip->id, $this->getUser(), $r->request->getInt('from'), $r->request->getInt('to'), $r->request->getInt('quantity'));

            return $this->redirectToRoute('booking_show', ['id' => $b->id, 'confirmed' => 1]);
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('trip_show', ['id' => $trip->id]);
        }
    }

    #[Route('/booking/{id<\d+>}', name: 'booking_show', methods: ['GET'])]
    public function show(Booking $booking, EntityManagerInterface $em): Response
    {
        $this->authorize($booking);

        return $this->render('booking/show.html.twig', ['booking' => $booking, 'ownReview' => $em->getRepository(Review::class)->findOneBy(['booking' => $booking, 'author' => $this->getUser()])]);
    }

    #[Route('/booking/{id<\d+>}/cancel', name: 'booking_cancel', methods: ['POST'])]
    public function cancel(Booking $booking, Request $r, BookingService $service): Response
    {
        $this->authorize($booking);
        if (!$this->isCsrfTokenValid('cancel'.$booking->id, $r->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $service->cancel($booking->id, $this->getUser());
            $this->addFlash('success', 'Réservation annulée. Le remboursement simulé est enregistré.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('booking_show', ['id' => $booking->id]);
    }

    #[Route('/booking/{id<\d+>}/review', name: 'booking_review', methods: ['GET', 'POST'])]
    public function review(Booking $booking, Request $r, ReviewService $reviews): Response
    {
        $this->authorize($booking);
        $form = $this->createFormBuilder()->add('rating', IntegerType::class, ['label' => 'Note sur 5', 'attr' => ['min' => 1, 'max' => 5], 'constraints' => [new Assert\NotNull(), new Assert\Range(min: 1, max: 5)]])->add('comment', TextareaType::class, ['label' => 'Votre expérience', 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 1000)]])->getForm();
        $form->handleRequest($r);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $reviews->submit($booking->id, $this->getUser(), $form->get('rating')->getData(), $form->get('comment')->getData());
                $this->addFlash('success', 'Merci pour votre avis.');

                return $this->redirectToRoute('booking_show', ['id' => $booking->id]);
            } catch (\DomainException $e) {
                $form->addError(new \Symfony\Component\Form\FormError($e->getMessage()));
            }
        }

        return $this->render('shared/form.html.twig', ['form' => $form, 'title' => 'Comment s’est passé le trajet ?', 'eyebrow' => 'Votre avis', 'description' => 'Une note utile, un commentaire respectueux.', 'submit' => 'Publier mon avis']);
    }

    private function authorize(Booking $b): void
    {
        $u = $this->getUser();
        if (!$u instanceof User || ($b->passenger->id !== $u->id && $b->trip->driver->id !== $u->id && !$this->isGranted('ROLE_ADMIN'))) {
            throw $this->createAccessDeniedException();
        }
    }
}
