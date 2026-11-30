<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\DataFixtures\AppFixtures;
use App\Entity\Booking;
use App\Entity\Trip;
use App\Entity\User;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccessTest extends WebTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertStringEndsWith('_test', $em->getConnection()->getDatabase());
        (new ORMPurger($em))->purge();
        self::getContainer()->get(AppFixtures::class)->load($em);
        self::ensureKernelShutdown();
    }

    public function testPublicPagesAndAnonymousProtection(): void
    {
        $client = self::createClient();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        foreach (['/', '/trajets', '/trajets?from=1&to=3&max_price=200', '/connexion', '/inscription'] as $url) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful();
        }
        $client->request('GET', '/dashboard');
        self::assertResponseRedirects('/connexion');
    }

    public function testGeocodingPrefillsWithoutSavingOrCoordinateValidationErrors(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $admin = $em->getRepository(User::class)->findOneBy(['email' => 'admin@atlasride.example']);
        $count = $em->getRepository(\App\Entity\City::class)->count([]);
        $planner = new \App\Service\RoutePlanner(
            new \Symfony\Component\HttpClient\MockHttpClient([new \Symfony\Component\HttpClient\Response\MockResponse('[{"lat":"29.6974","lon":"-9.7316"}]')]),
            new \Symfony\Component\Cache\Adapter\ArrayAdapter(),
            'https://nominatim.test', 'https://osrm.test', 'AtlasRide-Test', sys_get_temp_dir().'/atlasride-lookup-'.bin2hex(random_bytes(5))
        );
        self::getContainer()->set(\App\Service\RoutePlanner::class, $planner);
        $client->loginUser($admin);
        $crawler = $client->request('GET', '/admin/cities/new');
        $client->submit($crawler->selectButton('Rechercher les coordonnées')->form(['form[name]' => 'Tiznit']));
        self::assertResponseStatusCodeSame(303);
        $crawler = $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Coordonnées Nominatim préremplies');
        self::assertEquals(29.6974, (float) str_replace(',', '.', $crawler->filter('#form_latitude')->attr('value')));
        self::assertSame($count, $em->getRepository(\App\Entity\City::class)->count([]));
    }

    public function testMissingCityCoordinatesReturnValidationErrors(): void
    {
        $client = self::createClient();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $client->loginUser($em->getRepository(User::class)->findOneBy(['email' => 'admin@atlasride.example']));
        $crawler = $client->request('GET', '/admin/cities/new');
        $client->submit($crawler->selectButton('Enregistrer →')->form(['form[name]' => 'Dakhla', 'form[latitude]' => '', 'form[longitude]' => '']));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.error-list');
    }

    public function testMissingReviewRatingReturnsValidationError(): void
    {
        $client = self::createClient();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $trip = $em->getRepository(Trip::class)->findOneBy(['status' => 'completed']);
        $booking = $em->getRepository(Booking::class)->findOneBy(['trip' => $trip]);
        $client->loginUser($trip->driver);
        $crawler = $client->request('GET', '/booking/'.$booking->id.'/review');
        $client->submit($crawler->selectButton('Publier mon avis →')->form(['form[rating]' => '', 'form[comment]' => 'Trajet agréable']));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.error-list');
    }

    public function testBudgetWithoutCitiesUsesDisplayedWholeTripPrice(): void
    {
        $client = self::createClient();
        $client->request('GET', '/trajets?max_price=70');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(3, '.cards .card');
    }

    public function testObjectAuthorizationAndAdminRole(): void
    {
        $client = self::createClient();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $u = $em->getRepository(User::class)->findOneBy(['email' => 'mehdi@atlasride.example']);
        $b = $em->getRepository(Booking::class)->findOneBy([]);
        $id = $b->id;
        $client->loginUser($u);
        $client->request('GET', '/booking/'.$id);
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $admin = $em->getRepository(User::class)->findOneBy(['email' => 'admin@atlasride.example']);
        $client->loginUser($admin);
        foreach (['users', 'cities', 'vehicles', 'trips', 'bookings', 'reviews'] as $type) {
            $client->request('GET', '/admin/'.$type);
            self::assertResponseIsSuccessful();
        }
    }

    public function testLoginAndBookingWorkflowWithCsrf(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/connexion');
        $client->submit($crawler->selectButton('Se connecter →')->form(['_username' => 'passenger@atlasride.example', '_password' => 'AtlasRide-Demo-2026!']));
        self::assertResponseRedirects();
        $client->followRedirect();
        self::assertSelectorExists('h1');
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $t = $em->getRepository(Trip::class)->findOneBy(['status' => 'published'], ['id' => 'ASC']);
        $id = $t->id;
        $crawler = $client->request('GET', '/trajets/'.$id);
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Réserver et simuler le paiement →')->form();
        $client->submit($form);
        self::assertResponseRedirects();
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'Votre place est réservée');
        $path = $client->getRequest()->getPathInfo();
        $client->request('POST', $path.'/cancel', ['_token' => 'invalid']);
        self::assertResponseStatusCodeSame(403);
        $crawler = $client->request('GET', $path);
        $client->submit($crawler->selectButton('Annuler ma réservation')->form());
        self::assertResponseRedirects();
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'Remboursé');
    }

    public function testRegistrationValidationAndProfile(): void
    {
        $client = self::createClient();
        $c = $client->request('GET', '/inscription');
        $client->submit($c->selectButton('Créer mon compte →')->form(['registration[name]' => 'Nouveau Membre', 'registration[email]' => 'new@atlasride.example', 'registration[plainPassword]' => 'password-long-demo']));
        self::assertResponseRedirects('/connexion');
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $u = $em->getRepository(User::class)->findOneBy(['email' => 'new@atlasride.example']);
        self::assertNotSame('password-long-demo', $u->password);
        $client->loginUser($u);
        $c = $client->request('GET', '/profile/edit');
        $client->submit($c->selectButton('Enregistrer →')->form(['form[name]' => 'Nouveau Nom']));
        self::assertResponseRedirects('/dashboard');
    }
}
