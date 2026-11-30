<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\DataFixtures\AppFixtures;
use App\Entity\Booking;
use App\Entity\Trip;
use App\Entity\User;
use App\Service\BookingService;
use App\Service\ReviewService;
use App\Service\SeatAvailability;
use App\Service\TripService;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class BusinessTest extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(\Doctrine\DBAL\Platforms\AbstractMySQLPlatform::class, $this->em->getConnection()->getDatabasePlatform());
        self::assertStringEndsWith('_test', $this->em->getConnection()->getDatabase());
        (new ORMPurger($this->em))->purge();
        self::getContainer()->get(AppFixtures::class)->load($this->em);
    }

    private function trip(): Trip
    {
        return $this->em->getRepository(Trip::class)->findOneBy(['status' => 'published'], ['id' => 'ASC']);
    }

    private function user(string $name = 'amina'): User
    {
        return $this->em->getRepository(User::class)->findOneBy(['email' => $name.'@atlasride.example']);
    }

    private function reserve(int $from = 1, int $to = 3, int $quantity = 1): Booking
    {
        $t = $this->trip();

        return self::getContainer()->get(BookingService::class)->reserve($t->id, $this->user(), $t->stops->get($from)->id, $t->stops->get($to)->id, $quantity);
    }

    public function testReservationPaymentAndPassengerCancellationAreAtomic(): void
    {
        $b = $this->reserve(1, 3, 3);
        self::assertSame(58500, $b->amountCents);
        self::assertSame('paid', $b->payment->status);
        self::getContainer()->get(BookingService::class)->cancel($b->id, $this->user());
        self::assertSame('cancelled', $b->status);
        self::assertSame('refunded', $b->payment->status);
        $b2 = $this->reserve(1, 3, 3);
        self::assertSame('confirmed', $b2->status);
    }

    public function testNonOverlappingBookingCanReuseAllSeats(): void
    {
        $this->reserve(1, 3, 3);
        self::assertSame(3, (new SeatAvailability())->between($this->trip(), [], 1, 3));
        $t = $this->trip();
        $b = self::getContainer()->get(BookingService::class)->reserve($t->id, $this->user('mehdi'), $t->stops->get(0)->id, $t->stops->get(1)->id, 2);
        self::assertSame(2, $b->quantity);
    }

    public function testInsufficientCapacityRollsBackBookingAndPayment(): void
    {
        $this->reserve(1, 3, 3);
        $this->expectException(\DomainException::class);
        $this->reserve(1, 2, 1);
    }

    public static function invalidRequests(): array
    {
        return [[-1, 0, 1], [0, 0, 1], [2, 1, 1], [0, 3, 0], [0, 3, -1], [0, 3, 4]];
    }

    #[DataProvider('invalidRequests')]
    public function testInvalidRequests(int $from, int $to, int $quantity): void
    {
        $t = $this->trip();
        $this->expectException(\DomainException::class);
        self::getContainer()->get(BookingService::class)->reserve($t->id, $this->user(), $from < 0 ? -1 : $t->stops->get($from)->id, $t->stops->get($to)->id, $quantity);
    }

    public function testStopsFromAnotherTripAreRejected(): void
    {
        $t = $this->trip();
        $other = $this->em->getRepository(Trip::class)->findOneBy(['driver' => $this->user()]);
        $this->expectException(\DomainException::class);
        self::getContainer()->get(BookingService::class)->reserve($t->id, $this->user(), $t->stops->first()->id, $other->stops->last()->id, 1);
    }

    public function testSelfBookingIsRejected(): void
    {
        $t = $this->trip();
        $this->expectException(\DomainException::class);
        self::getContainer()->get(BookingService::class)->reserve($t->id, $t->driver, $t->stops->first()->id, $t->stops->last()->id, 1);
    }

    public function testDriverCancellationRefundsEveryConfirmedBooking(): void
    {
        $b = $this->reserve();
        $t = $this->trip();
        self::getContainer()->get(TripService::class)->transition($t->id, $t->driver, 'cancel');
        self::assertSame('cancelled', $t->status);
        self::assertSame('refunded', $b->payment->status);
        foreach ($this->em->getRepository(Booking::class)->findBy(['trip' => $t]) as $booking) {
            self::assertSame('cancelled', $booking->status);
        }
    }

    public function testPassengerCannotCancelSomeoneElseBooking(): void
    {
        $b = $this->reserve();
        $this->expectException(\DomainException::class);
        self::getContainer()->get(BookingService::class)->cancel($b->id, $this->user('mehdi'));
    }

    public function testDriverCannotModifyBookedTrip(): void
    {
        $t = $this->trip();
        $this->expectException(\DomainException::class);
        self::getContainer()->get(TripService::class)->edit($t->id, $t->driver, fn () => null);
    }

    public function testReviewBeforeCompletionIsRejected(): void
    {
        $b = $this->reserve();
        $this->expectException(\DomainException::class);
        self::getContainer()->get(ReviewService::class)->submit($b->id, $this->user(), 5, 'Bien');
    }

    public function testBothParticipantsCanReviewAfterCompletion(): void
    {
        $b = $this->reserve();
        $t = $b->trip;
        foreach ($t->stops as $i => $s) {
            $s->departsAt = (new \DateTimeImmutable('-2 days'))->modify('+'.$i.' hours');
        } $this->em->flush();
        self::getContainer()->get(TripService::class)->transition($t->id, $t->driver, 'complete');
        self::assertSame('completed', $b->status);
        $r = self::getContainer()->get(ReviewService::class)->submit($b->id, $this->user(), 4, 'Bon trajet');
        self::assertSame($t->driver->id, $r->recipient->id);
        $r2 = self::getContainer()->get(ReviewService::class)->submit($b->id, $t->driver, 5, 'Ponctuelle');
        self::assertSame($b->passenger->id, $r2->recipient->id);
    }

    public function testDuplicateReviewIsRejected(): void
    {
        $t = $this->em->getRepository(Trip::class)->findOneBy(['status' => 'completed']);
        $b = $this->em->getRepository(Booking::class)->findOneBy(['trip' => $t]);
        $this->expectException(\DomainException::class);
        self::getContainer()->get(ReviewService::class)->submit($b->id, $b->passenger, 5, 'Encore');
    }

    public static function closedStates(): array
    {
        return [['cancelled'], ['completed'], ['departed']];
    }

    #[DataProvider('closedStates')]
    public function testClosedOrDepartedTripCannotBeBooked(string $state): void
    {
        $t = $this->trip();
        if ('departed' === $state) {
            foreach ($t->stops as $i => $stop) {
                $stop->departsAt = (new \DateTimeImmutable('-1 hour'))->modify('+'.$i.' hours');
            }
        } else {
            $t->status = $state;
        }
        $this->em->flush();
        $this->expectException(\DomainException::class);
        self::getContainer()->get(BookingService::class)->reserve($t->id, $this->user(), $t->stops->get(1)->id, $t->stops->get(3)->id, 1);
    }

    public function testPassengerCancellationAfterBoardingIsRejected(): void
    {
        $b = $this->reserve();
        $b->departureStop->departsAt = new \DateTimeImmutable('-1 minute');
        $this->em->flush();
        $this->expectException(\DomainException::class);
        self::getContainer()->get(BookingService::class)->cancel($b->id, $b->passenger);
    }

    public function testPrematureCompletionIsRejected(): void
    {
        $t = $this->trip();
        $this->expectException(\DomainException::class);
        self::getContainer()->get(TripService::class)->transition($t->id, $t->driver, 'complete');
    }

    public function testUnauthorizedDriverCancellationIsRejected(): void
    {
        $t = $this->trip();
        $this->expectException(\DomainException::class);
        self::getContainer()->get(TripService::class)->transition($t->id, $this->user(), 'cancel');
    }

    public function testCancelledBookingCannotReviewCompletedTrip(): void
    {
        $b = $this->reserve();
        self::getContainer()->get(BookingService::class)->cancel($b->id, $b->passenger);
        $t = $b->trip;
        foreach ($t->stops as $i => $stop) {
            $stop->departsAt = (new \DateTimeImmutable('-2 days'))->modify('+'.$i.' hours');
        }$this->em->flush();
        self::getContainer()->get(TripService::class)->transition($t->id, $t->driver, 'complete');
        $this->expectException(\DomainException::class);
        self::getContainer()->get(ReviewService::class)->submit($b->id, $b->passenger, 5, 'Avis interdit');
    }

    public function testOutsiderCannotReview(): void
    {
        $t = $this->em->getRepository(Trip::class)->findOneBy(['status' => 'completed']);
        $b = $this->em->getRepository(Booking::class)->findOneBy(['trip' => $t]);
        $this->expectException(\DomainException::class);
        self::getContainer()->get(ReviewService::class)->submit($b->id, $this->user(), 5, 'Avis interdit');
    }

    public static function invalidRatings(): array
    {
        return [[0], [6]];
    }

    #[DataProvider('invalidRatings')]
    public function testRatingConstraints(int $rating): void
    {
        $t = $this->em->getRepository(Trip::class)->findOneBy(['status' => 'completed']);
        $b = $this->em->getRepository(Booking::class)->findOneBy(['trip' => $t]);
        $this->expectException(\DomainException::class);
        self::getContainer()->get(ReviewService::class)->submit($b->id, $t->driver, $rating, 'Texte');
    }

    public function testUsedVehicleCannotBeChanged(): void
    {
        $t = $this->trip();
        $submitted = clone $t->vehicle;
        $submitted->seats = 1;
        $this->expectException(\DomainException::class);
        self::getContainer()->get(\App\Service\VehicleService::class)->save($t->driver, $submitted, $t->vehicle->id);
    }

    public function testDriverCannotCancelAfterDeparture(): void
    {
        $t = $this->trip();
        $t->stops->first()->departsAt = new \DateTimeImmutable('-1 minute');
        $this->em->flush();
        $this->expectException(\DomainException::class);
        self::getContainer()->get(TripService::class)->transition($t->id, $t->driver, 'cancel');
    }

    public function testDuplicateCancellationCannotRefundTwice(): void
    {
        $b = $this->reserve();
        self::getContainer()->get(BookingService::class)->cancel($b->id, $b->passenger);
        self::assertSame('refunded', $b->payment->status);
        $this->expectException(\DomainException::class);
        self::getContainer()->get(BookingService::class)->cancel($b->id, $b->passenger);
    }

    public function testGenuinelyCompetingMySqlTransactionsCannotOverbook(): void
    {
        $t = $this->trip();
        $t->seats = 1;
        $this->em->flush();
        $conn = $this->em->getConnection();
        $conn->beginTransaction();
        $conn->executeQuery('SELECT id FROM trip WHERE id = ? FOR UPDATE', [$t->id]);
        $dir = sys_get_temp_dir().'/atlasride-race-'.bin2hex(random_bytes(6));
        mkdir($dir);
        $processes = [];
        try {
            for ($i = 0; $i < 2; ++$i) {
                $args = [PHP_BINARY, dirname(__DIR__).'/Support/reserve-worker.php', (string) $t->id, (string) $this->user($i ? 'mehdi' : 'amina')->id, (string) $t->stops->get(1)->id, (string) $t->stops->get(3)->id, $dir.'/'.$i, self::$kernel->isDebug() ? '1' : '0'];
                $pipes = [];
                $proc = proc_open($args, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__, 2));
                $processes[] = [$proc, $pipes];
            }
            $deadline = microtime(true) + 60;
            $ready = static fn () => is_file($dir.'/0') && is_file($dir.'/1') && (int) file_get_contents($dir.'/0') > 0 && (int) file_get_contents($dir.'/1') > 0;
            while (!$ready() && microtime(true) < $deadline) {
                foreach ($processes as [$proc, $pipes]) {
                    if (!proc_get_status($proc)['running']) {
                        self::fail('Worker bootstrap failed: '.stream_get_contents($pipes[2]));
                    }
                }
                clearstatcache();
                usleep(20000);
            }
            self::assertFileExists($dir.'/0');
            self::assertFileExists($dir.'/1');
            $connectionIds = [(int) file_get_contents($dir.'/0'), (int) file_get_contents($dir.'/1')];
            self::assertCount(2, array_unique($connectionIds), 'Workers must own distinct MySQL connections.');
            $deadline = microtime(true) + 30;
            $blockedIds = [];
            do {
                $blockedIds = [];
                foreach ($conn->fetchAllAssociative('SHOW FULL PROCESSLIST') as $row) {
                    if (in_array((int) $row['Id'], $connectionIds, true) && preg_match('/FOR\\s+UPDATE/i', $row['Info'] ?? '')) {
                        $blockedIds[] = (int) $row['Id'];
                    }
                }
                if (count($blockedIds) < 2) {
                    usleep(20000);
                }
            } while (count($blockedIds) < 2 && microtime(true) < $deadline);
            self::assertCount(2, $blockedIds, 'Observe both real SELECT FOR UPDATE statements while the parent still owns the row lock.');
            usleep(300000);
            foreach ($processes as [$proc]) {
                self::assertTrue(proc_get_status($proc)['running'], 'Both independent workers must be blocked by the parent transaction.');
            }
            $conn->commit();
            $results = [];
            foreach ($processes as [$proc,$pipes]) {
                fclose($pipes[0]);
                $out = stream_get_contents($pipes[1]);
                $err = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($proc);
                $result = json_decode($out, true);
                self::assertIsArray($result, $out.$err);
                self::assertGreaterThan(0.25, $result['elapsed']);
                $results[] = $result['result'];
            }
            sort($results);
            self::assertSame(['capacity_rejected', 'confirmed'], $results);
            self::assertSame(1, (int) $conn->fetchOne("SELECT SUM(quantity) FROM booking WHERE trip_id=? AND status='confirmed' AND departure_stop_id=?", [$t->id, $t->stops->get(1)->id]));
        } finally {
            foreach ($processes as [$proc, $pipes]) {
                if (is_resource($proc)) {
                    if (proc_get_status($proc)['running']) {
                        proc_terminate($proc);
                    }
                    foreach ($pipes as $pipe) {
                        if (is_resource($pipe)) {
                            fclose($pipe);
                        }
                    }
                    proc_close($proc);
                }
            }
            if ($conn->isTransactionActive()) {
                $conn->rollBack();
            }
            foreach (glob($dir.'/*') as $file) {
                unlink($file);
            } rmdir($dir);
        }
    }
}
