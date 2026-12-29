<?php

declare(strict_types=1);

namespace App\Installation;

use App\Administration\GrrWebsite;
use App\Shared\Text\StoredText;
use Doctrine\DBAL\Connection;

/** Crée les tables de GRR et leurs premières données, avec le script commun à l'ancienne version (installation/tables.my.sql). */
final readonly class Schema
{
    private const FILE = __DIR__.'/../../../installation/tables.my.sql';
    private const DEFAULT_SETTINGS = __DIR__.'/../../config/installation/settings.php';
    private const BOOKABLE_YEARS = 3;

    /** @return non-empty-list<string> noms des tables, sans préfixe */
    public function tables(): array
    {
        preg_match_all('/^CREATE TABLE grr_(\w+)/m', (string) file_get_contents(self::FILE), $matches);

        return $matches[1] ?: throw new \LogicException('Aucune table dans '.self::FILE);
    }

    /** Remplace les tables de GRR qui existeraient déjà dans cette base. */
    public function createTables(Connection $connection, string $tablePrefix, NewSite $site): void
    {
        $values = array_map(static fn (string $value): string => substr($connection->quote($value), 1, -1), [
            'VariableInstal01' => StoredText::encode($site->company),
            'VariableInstal02' => $site->url,
            'VariableInstal03' => $site->webmasterEmail,
            'VariableInstal04' => $site->supportEmail,
            'VariableInstal05' => password_hash($site->password, \PASSWORD_DEFAULT),
            'VariableInstal06' => $site->email,
            'VariableInstal07' => GrrWebsite::INSTALLED_VERSION,
            'VariableInstal08' => $site->locale,
        ]);
        $sql = (string) preg_replace('/^--.*$/m', '', (string) file_get_contents(self::FILE));
        $sql = (string) preg_replace('/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO) grr_/m', '$1 '.$tablePrefix.'_', $sql);
        foreach (preg_split('/;\s*$/m', $sql) ?: [] as $statement) {
            if ('' !== trim($statement)) {
                $connection->executeStatement(strtr($statement, $values));
            }
        }
    }

    /** @param array<string, string> $overrides réglages différents de ceux d'une installation ordinaire */
    public function insertSettings(Connection $connection, string $tablePrefix, NewSite $site, array $overrides = []): void
    {
        /** @var array<string, string> $defaults */
        $defaults = require self::DEFAULT_SETTINGS;
        $timezone = new \DateTimeZone($site->timezone ?: date_default_timezone_get());
        $year = (int) (new \DateTimeImmutable('now', $timezone))->format('Y');
        $day = static fn (string $date): string => (string) (new \DateTimeImmutable($date, $timezone))->getTimestamp();

        foreach ([
            ...$defaults,
            'default_language' => $site->locale,
            // Les autres langues s'activent dans la configuration générale
            'langues_dispo' => $site->locale,
            'fuseau_horaire' => $site->timezone,
            'begin_bookings' => $day("$year-01-01 00:00:00"),
            'end_bookings' => $day(($year + self::BOOKABLE_YEARS).'-12-31 23:59:59'),
            'version' => GrrWebsite::DATABASE_VERSION,
            ...$overrides,
        ] as $name => $value) {
            $connection->executeStatement("INSERT IGNORE INTO {$tablePrefix}_setting (NAME, VALUE) VALUES (?, ?)", [$name, $value]);
        }
    }
}
