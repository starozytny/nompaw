<?php

namespace App\Command\Invest;

use App\Entity\Main\User;
use App\Service\Invest\InQuoteService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Cron-able twin of the "Actualiser les cours" button (Invest is user_id=1 only). */
#[AsCommand(name: 'app:invest:quotes:refresh', description: "Enregistre le cours du jour des lignes d'investissement détenues")]
class RefreshQuotesCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly InQuoteService $quoteService)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $user = $this->em->find(User::class, 1);
        if (!$user) {
            $io->error('Utilisateur 1 introuvable.');

            return Command::FAILURE;
        }

        $result = $this->quoteService->refresh($user);
        foreach ($result['updated'] as $u) {
            $io->writeln(sprintf('%s : %.4f € → %.2f €', $u['line'], $u['price'], $u['value']));
        }
        foreach ($result['skipped'] as $s) {
            $io->warning($s['line'] . ' : ' . $s['reason']);
        }

        return Command::SUCCESS;
    }
}
