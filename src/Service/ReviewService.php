<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Review;
use App\Entity\Trip;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class ReviewService
{
    public function __construct(private EntityManagerInterface $em, private TripTransaction $transactions)
    {
    }

    public function submit(int $bookingId, User $author, int $rating, string $comment): Review
    {
        $tripId = $this->em->getConnection()->fetchOne('SELECT trip_id FROM booking WHERE id = ?', [$bookingId]);
        if (!$tripId) {
            throw new \DomainException('Réservation introuvable.');
        }

        return $this->transactions->run((int) $tripId, function (Trip $trip) use ($bookingId, $author, $rating, $comment) {
            $booking = $this->em->find(Booking::class, $bookingId);
            $this->em->refresh($booking);
            if ('completed' !== $trip->status || 'completed' !== $booking->status || $trip->arrival() > new \DateTimeImmutable()) {
                throw new \DomainException('Un avis nécessite une réservation et un trajet terminés.');
            }
            if ($author->id !== $booking->passenger->id && $author->id !== $trip->driver->id) {
                throw new \DomainException('Vous ne participez pas à cette réservation.');
            }
            $recipient = $author->id === $trip->driver->id ? $booking->passenger : $trip->driver;
            if ($recipient->id === $author->id || $this->em->getRepository(Review::class)->findOneBy(['booking' => $booking, 'author' => $author])) {
                throw new \DomainException('Auto-évaluation ou avis déjà déposé.');
            }
            if ($rating < 1 || $rating > 5 || mb_strlen(trim($comment)) < 1 || mb_strlen($comment) > 1000) {
                throw new \DomainException('Donnez une note de 1 à 5 et un commentaire de 1 à 1 000 caractères.');
            }
            $review = new Review();
            $review->booking = $booking;
            $review->author = $author;
            $review->recipient = $recipient;
            $review->rating = $rating;
            $review->comment = trim($comment);
            $this->em->persist($review);

            return $review;
        });
    }
}
