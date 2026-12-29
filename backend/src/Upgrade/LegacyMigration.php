<?php

declare(strict_types=1);

namespace App\Upgrade;

use App\Shared\Database\Tables;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Étape de la mise à jour d'une base créée par une ancienne version de GRR, dont le numéro est dans les réglages.
 * Ce numéro ne change qu'à la dernière étape : une mise à jour interrompue reprend où elle s'est arrêtée.
 */
abstract class LegacyMigration extends AbstractMigration
{
    private const TARGET = 500000;

    protected Tables $tables;
    protected SchemaAlignment $alignment;

    public function prepare(Tables $tables, SchemaAlignment $alignment): void
    {
        $this->tables = $tables;
        $this->alignment = $alignment;
    }

    final public function up(Schema $schema): void
    {
        $version = DatabaseVersion::normalize($this->setting('version') ?? '');
        $this->skipIf($version >= self::TARGET, 'La base est déjà à jour.');
        $this->abortIf($version < DatabaseVersion::OLDEST, 'La mise à jour part au plus tôt de GRR 3.2. Installez d\'abord GRR 4.6 pour mettre à jour cette base, puis recommencez.');

        // Les anciennes versions écrivaient des dates et des textes vides que MySQL refuse par défaut
        $this->addSql("SET SESSION sql_mode = ''");
        $this->upgrade($version);
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Restaurez la sauvegarde faite avant la mise à jour.');
    }

    /** @param int $version version de départ, comme 403000 pour 4.3 */
    abstract protected function upgrade(int $version): void;

    protected function setting(string $name): ?string
    {
        $value = $this->connection->fetchOne(\sprintf('SELECT VALUE FROM %s WHERE NAME = ?', $this->tables->name('setting')), [$name]);

        return false === $value ? null : (string) $value;
    }

    protected function hasColumn(string $table, string $column): bool
    {
        return \in_array(strtolower($column), $this->alignment->columns($this->tables->name($table)), true);
    }
}
