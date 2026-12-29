<?php

declare(strict_types=1);

namespace App\Task;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/** À lancer régulièrement par le planificateur du serveur. */
#[AsCommand('app:daily-tasks', 'Supprime les réservations non confirmées, réclame les ressources en retard et envoie le rappel de la semaine')]
final class DailyTasksCommand extends Command
{
    public function __construct(private readonly DailyTasks $tasks)
    {
        parent::__construct();
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->writeln($this->tasks->run());

        return Command::SUCCESS;
    }
}
