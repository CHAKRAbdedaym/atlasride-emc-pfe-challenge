<?php

declare(strict_types=1);
// Independent PHP process, Symfony kernel, PDO connection and transaction.
require dirname(__DIR__, 2).'/vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(dirname(__DIR__, 2).'/.env');
$kernel = new App\Kernel('test', '1' === $argv[6]);
$kernel->boot();
$c = $kernel->getContainer()->get('test.service_container');
$em = $c->get(Doctrine\ORM\EntityManagerInterface::class);
$user = $em->find(App\Entity\User::class, (int) $argv[2]);
$service = $c->get(App\Service\BookingService::class);
file_put_contents($argv[5], (string) $em->getConnection()->fetchOne('SELECT CONNECTION_ID()'));
$start = microtime(true);
try {
    $service->reserve((int) $argv[1], $user, (int) $argv[3], (int) $argv[4], 1);
    $result = 'confirmed';
} catch (DomainException $e) {
    $result = str_contains($e->getMessage(), 'assez de places') ? 'capacity_rejected' : $e->getMessage();
}
echo json_encode(['result' => $result, 'elapsed' => microtime(true) - $start]);
