<?php

declare(strict_types=1);

namespace App\Upgrade;

use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\Version\MigrationFactory as MigrationFactoryInterface;
use Psr\Log\LoggerInterface;

/** Donne aux migrations ce dont elles ont besoin : le préfixe des tables et leur structure de référence. */
final readonly class MigrationFactory implements MigrationFactoryInterface
{
    public function __construct(
        private Connection $connection,
        private LoggerInterface $logger,
        private Tables $tables,
        private SchemaAlignment $alignment,
    ) {
    }

    public function createVersion(string $migrationClassName): AbstractMigration
    {
        $migration = new $migrationClassName($this->connection, $this->logger);
        \assert($migration instanceof AbstractMigration);
        if ($migration instanceof LegacyMigration) {
            $migration->prepare($this->tables, $this->alignment);
        }

        return $migration;
    }
}
