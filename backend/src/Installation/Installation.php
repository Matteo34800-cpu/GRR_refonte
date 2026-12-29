<?php

declare(strict_types=1);

namespace App\Installation;

use App\Shared\Database\Tables;
use App\Upgrade\DatabaseUpgrade;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DatabaseException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Dit si GRR est installé. Dès qu'une base est configurée, l'assistant est fermé : une panne ne doit pas permettre d'en brancher une autre. */
final readonly class Installation
{
    public function __construct(
        #[Autowire('%env(DATABASE_URL)%')] private string $databaseUrl,
        private Connection $connection,
        private Tables $tables,
        private Schema $schema,
        private DatabaseUpgrade $upgrade,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== $this->databaseUrl;
    }

    public function state(): InstallationState
    {
        if (!$this->isConfigured()) {
            return InstallationState::Missing;
        }
        try {
            $missing = $this->missingTables();

            return match (true) {
                \in_array($this->tables->name('setting'), $missing, true) => InstallationState::TablesMissing,
                $this->upgrade->isNeeded() => InstallationState::Outdated,
                [] !== $missing => InstallationState::TablesMissing,
                false === $this->connection->fetchOne(\sprintf("SELECT 1 FROM %s WHERE NAME = 'sessionMaxLength'", $this->tables->name('setting'))) => InstallationState::SettingsMissing,
                default => InstallationState::Installed,
            };
        } catch (DatabaseException) {
            return InstallationState::Unreachable;
        }
    }

    /** @return list<string> */
    public function missingTables(): array
    {
        $present = array_map(strtolower(...), array_map(strval(...), $this->connection->fetchFirstColumn('SHOW TABLES')));

        return array_values(array_filter(
            array_map($this->tables->name(...), $this->schema->tables()),
            static fn (string $table): bool => !\in_array(strtolower($table), $present, true),
        ));
    }
}
