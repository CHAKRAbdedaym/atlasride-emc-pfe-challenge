<?php

declare(strict_types=1);

namespace App\Command;

use App\DataFixtures\AppFixtures;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:seed', description: 'Initialise une base vide sans écraser les données existantes.')]
final class SeedCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private AppFixtures $fixtures)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->em->wrapInTransaction(function () use ($output) {
            if ($this->em->getRepository(User::class)->count([]) > 0) {
                $output->writeln('Base existante : aucune donnée modifiée.');

                return;
            }
            $this->fixtures->load($this->em);
            $output->writeln('Démonstration initialisée (données fictives).');
        });

        return Command::SUCCESS;
    }
}
