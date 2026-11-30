<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Payment;
use App\Entity\Review;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Entity\Vehicle;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher, #[Autowire('%env(DEMO_PASSWORD)%')] private string $demoPassword)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $people = [];
        foreach (['admin' => 'Équipe AtlasRide', 'driver' => 'Yassine Amrani', 'passenger' => 'Salma El Idrissi', 'amina' => 'Amina Bennani', 'mehdi' => 'Mehdi Alami'] as $key => $name) {
            $user = new User();
            $user->email = $key.'@atlasride.example';
            $user->name = $name;
            $user->roles = 'admin' === $key ? ['ROLE_ADMIN'] : [];
            $user->password = $this->hasher->hashPassword($user, $this->demoPassword);
            $manager->persist($user);
            $people[$key] = $user;
        }
        $cities = [];
        foreach ([['Agadir', 30.4278, -9.5981], ['Essaouira', 31.5085, -9.7595], ['Marrakech', 31.6295, -7.9811], ['Casablanca', 33.5731, -7.5898], ['Rabat', 34.0209, -6.8416], ['Fès', 34.0181, -5.0078], ['Ouarzazate', 30.9189, -6.8934], ['Tanger', 35.7595, -5.8340], ['Taroudant', 30.4703, -8.8769]] as [$name,$lat,$lon]) {
            $city = new City();
            $city->name = $name;
            $city->latitude = (string) $lat;
            $city->longitude = (string) $lon;
            $cities[$name] = $city;
            $manager->persist($city);
        }
        $vehicles = [];
        foreach (['driver' => ['Dacia Duster', 'Blanc', 3], 'amina' => ['Renault Clio', 'Bleu', 3], 'mehdi' => ['Peugeot 3008', 'Gris', 4]] as $owner => [$model,$color,$seats]) {
            $v = new Vehicle();
            $v->owner = $people[$owner];
            $v->model = $model;
            $v->color = $color;
            $v->seats = $seats;
            $manager->persist($v);
            $vehicles[$owner] = $v;
        }
        $routes = [
            ['driver', ['Agadir', 'Essaouira', 'Marrakech', 'Casablanca'], 1, 8],
            ['amina', ['Marrakech', 'Casablanca', 'Rabat'], 1, 9],
            ['mehdi', ['Agadir', 'Taroudant', 'Ouarzazate'], 2, 7],
            ['driver', ['Casablanca', 'Rabat', 'Tanger'], 3, 8],
            ['amina', ['Essaouira', 'Marrakech'], 2, 14],
            ['mehdi', ['Rabat', 'Fès'], 1, 15],
            ['driver', ['Agadir', 'Marrakech'], -3, 8],
            ['amina', ['Marrakech', 'Ouarzazate'], 4, 10],
            ['mehdi', ['Fès', 'Rabat', 'Casablanca'], 5, 9],
        ];
        foreach ($routes as $i => [$owner,$names,$days,$hour]) {
            $trip = new Trip();
            $trip->driver = $people[$owner];
            $trip->vehicle = $vehicles[$owner];
            $trip->seats = $vehicles[$owner]->seats;
            $trip->description = ['Départ du centre-ville. Un bagage cabine par personne. Merci d’être à l’heure.', 'Trajet convivial, conduite tranquille. Petit bagage bienvenu.', 'Pause café prévue en chemin. Rendez-vous près de la gare.'][$i % 3];
            $date = (new \DateTimeImmutable('today', new \DateTimeZone('Africa/Casablanca')))->modify(sprintf('%+d days', $days))->setTime($hour, 0);
            foreach ($names as $pos => $name) {
                $stop = new TripStop();
                $stop->city = $cities[$name];
                $stop->position = $pos;
                $stop->departsAt = $date->modify('+'.($pos * 180).' minutes')->setTimezone(new \DateTimeZone('UTC'));
                $stop->priceToNext = $pos < count($names) - 1 ? [6500, 8500, 11000][$pos % 3] : 0;
                $stop->distanceToNext = $pos < count($names) - 1 ? [175000, 190000, 240000][$pos % 3] : 0;
                $trip->addStop($stop);
            }
            if ($days < 0) {
                $trip->status = 'completed';
            }
            $manager->persist($trip);
            if (0 === $i || $days < 0) {
                $b = new Booking();
                $b->trip = $trip;
                $b->passenger = $people['passenger'];
                $b->departureStop = $trip->stops->first();
                $b->arrivalStop = $trip->stops->get(1);
                $b->amountCents = 6500;
                $b->status = $days < 0 ? 'completed' : 'confirmed';
                $pay = new Payment();
                $pay->booking = $b;
                $pay->amountCents = $b->amountCents;
                $b->payment = $pay;
                $manager->persist($b);
                if ($days < 0) {
                    $r = new Review();
                    $r->booking = $b;
                    $r->author = $people['passenger'];
                    $r->recipient = $trip->driver;
                    $r->rating = 5;
                    $r->comment = 'Ponctuel et attentionné, le trajet s’est très bien passé.';
                    $manager->persist($r);
                }
            }
        }
        $manager->flush();
    }
}
