<?php

declare(strict_types=1);

namespace App\Demo;

use Doctrine\DBAL\Connection;

/** Crée les tables avec le script d'installation de l'ancienne version (installation/tables.my.sql). */
final class InstallationScript
{
    private const FILE = __DIR__.'/../../../installation/tables.my.sql';

    /** @param array<string, string> $placeholders valeurs demandées par l'assistant d'installation (« VariableInstalNN ») */
    public static function run(Connection $connection, string $tablePrefix, array $placeholders): void
    {
        $sql = (string) preg_replace('/^--.*$/m', '', (string) file_get_contents(self::FILE));
        $sql = (string) preg_replace('/(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO) grr_/', '$1 '.$tablePrefix.'_', $sql);
        foreach (preg_split('/;\s*$/m', strtr($sql, $placeholders)) ?: [] as $statement) {
            if ('' !== trim($statement)) {
                $connection->executeStatement($statement);
            }
        }
    }
}
