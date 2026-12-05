<?php

namespace App\Command\Rando;

use App\Repository\Rando\RaSuggestionRepository;
use App\Service\Rando\SuggestionPhotoImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:rando:suggestions:import-photos', description: "Récupère l'image principale de la sourceUrl des suggestions sans photo")]
class ImportSuggestionPhotosCommand extends Command
{
    public function __construct(private readonly RaSuggestionRepository $repository, private readonly SuggestionPhotoImporter $importer)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        foreach ($this->repository->findAll() as $suggestion) {
            if ($suggestion->getPhotoUrls() || !$suggestion->getSourceUrl()) {
                continue;
            }
            $photo = $this->importer->importFromPage($suggestion->getSourceUrl());
            if ($photo) {
                $this->repository->save($suggestion->setPhotoUrls([$photo]), true);
                $io->writeln(sprintf('%s → %s', $suggestion->getName(), $photo));
            } else {
                $io->warning($suggestion->getName() . ' : aucune image trouvée');
            }
        }

        return Command::SUCCESS;
    }
}
