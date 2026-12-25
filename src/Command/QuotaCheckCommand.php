<?php

namespace App\Command;

use App\Entity\Cabinet;
use App\Exception\QuotaDepasseException;
use App\Service\QuotaChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:quota-check', description: 'Affiche les quotas d\'un cabinet et teste les refus (démo)')]
class QuotaCheckCommand extends Command
{
    public function __construct(
        private readonly QuotaChecker $quotas,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('cabinet', InputArgument::REQUIRED, 'Identifiant du cabinet');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $cabinet = $this->em->find(Cabinet::class, (int) $input->getArgument('cabinet'));
        if (null === $cabinet) {
            $io->error('Cabinet introuvable.');

            return Command::FAILURE;
        }

        try {
            $u = $this->quotas->utilisation($cabinet);
            $io->writeln(\sprintf('Plan %s : %d/%d médecin(s), %d/%d rendez-vous ce mois-ci.', $u['plan'], $u['medecins'], $u['medecinsMax'], $u['rdvMois'], $u['rdvMax']));
            $this->quotas->verifierAjoutMedecin($cabinet);
            $io->success('Ajout d\'un médecin autorisé.');
        } catch (QuotaDepasseException $e) {
            $io->warning('Refusé : '.$e->getMessage());
        }

        return Command::SUCCESS;
    }
}
