<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\City;
use App\Service\RoutePlanner;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:api-smoke', description: 'Test réseau explicite Nominatim Agadir et itinéraire OSRM Agadir–Marrakech, avec cache et limite.')]
final class ApiSmokeCommand extends Command
{
    public function __construct(private RoutePlanner $planner, private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $geo = $this->planner->geocode('Agadir');
        $cities = [];
        foreach (['Agadir', 'Marrakech'] as $name) {
            $cities[] = $this->em->getRepository(City::class)->findOneBy(['name' => $name]);
        }
        $route = $this->planner->plan($cities);
        $output->writeln(json_encode(['geocode' => $geo, 'routeSource' => $route['source'], 'legs' => $route['legs'], 'geometryPoints' => count($route['geometry']['coordinates'] ?? [])], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return $geo && 'osrm' === $route['source'] ? Command::SUCCESS : Command::FAILURE;
    }
}
