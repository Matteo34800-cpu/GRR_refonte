<?php

declare(strict_types=1);

namespace App\Maintenance;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:backup', 'Sauvegarde la base de données, par exemple chaque nuit')]
final class BackupCommand extends Command
{
    public function __construct(private readonly Backup $backup)
    {
        parent::__construct();
    }

    public function __invoke(SymfonyStyle $io, #[Argument('Dossier où écrire le fichier')] string $directory): int
    {
        $path = rtrim($directory, '/').'/'.$this->backup->fileName();
        $file = is_dir($directory) ? fopen($path, 'w') : false;
        if (false === $file) {
            $io->error(\sprintf('Impossible d’écrire dans « %s ».', $directory));

            return Command::FAILURE;
        }
        foreach ($this->backup->sql() as $part) {
            fwrite($file, $part);
        }
        fclose($file);
        $io->success($path);

        return Command::SUCCESS;
    }
}
