<?php

namespace App\Command;

use App\Entity\Main\User;
use App\Repository\Main\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:drive:dav-password', description: "Génère (ou révoque avec --revoke) le mot de passe d'application WebDAV d'un utilisateur")]
class DriveDavPasswordCommand extends Command
{
    public function __construct(private readonly UserRepository $users, private readonly ManagerRegistry $doctrine)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('username', InputArgument::REQUIRED)->addOption('revoke');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $user = $this->users->findOneBy(['username' => $input->getArgument('username')]);
        if (!$user) {
            $output->writeln('<error>Utilisateur introuvable.</error>');

            return Command::FAILURE;
        }

        $password = $input->getOption('revoke') ? null : bin2hex(random_bytes(12));
        $user->setDavPassword($password ? password_hash($password, PASSWORD_DEFAULT) : null);
        $this->doctrine->getManagerForClass(User::class)->flush();
        $output->writeln($password ? "Mot de passe d'application (affiché une seule fois) : $password" : 'Accès WebDAV révoqué.');

        return Command::SUCCESS;
    }
}
