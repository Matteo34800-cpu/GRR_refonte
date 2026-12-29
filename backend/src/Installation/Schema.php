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

    public const COLLATION = 'utf8mb4_general_ci';

    /** @return non-empty-list<string> noms des tables, sans préfixe */
    public function tables(): array
    {
        return array_keys($this->definitions()) ?: throw new \LogicException('Aucune table dans '.self::FILE);
    }

    /** @return array<string, list<string>> colonnes et clés de chaque table, une par ligne, comme dans CREATE TABLE */
    public function definitions(): array
    {
        preg_match_all('/^CREATE TABLE grr_(\w+) \(\n(.*?)\n\)/ms', self::script(), $tables, \PREG_SET_ORDER);
        $definitions = [];
        foreach ($tables as [, $name, $lines]) {
            $definitions[$name] = array_map(static fn (string $line): string => rtrim(trim($line), ','), explode("\n", $lines));
        }

        return $definitions;
    }

    /** @return array<string, string> réglages d'une nouvelle installation, en plus de ceux que l'assistant demande */
    public function defaultSettings(): array
    {
        return require self::DEFAULT_SETTINGS;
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
        $sql = (string) preg_replace('/^--.*$/m', '', self::script());
        $sql = (string) preg_replace('/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO) grr_/m', '$1 '.$tablePrefix.'_', $sql);
        // Sans cela, une table prendrait le classement par défaut de la base, et MySQL refuse de comparer deux classements différents
        $sql = (string) preg_replace('/^\);$/m', ') DEFAULT CHARSET=utf8mb4 COLLATE='.self::COLLATION.';', $sql);
        foreach (preg_split('/;\s*$/m', $sql) ?: [] as $statement) {
            if ('' !== trim($statement)) {
                $connection->executeStatement(strtr($statement, $values));
            }
        }
    }

    /** @param array<string, string> $overrides réglages différents de ceux d'une installation ordinaire */
    public function insertSettings(Connection $connection, string $tablePrefix, NewSite $site, array $overrides = []): void
    {
        $timezone = new \DateTimeZone($site->timezone ?: date_default_timezone_get());
        $year = (int) (new \DateTimeImmutable('now', $timezone))->format('Y');
        $day = static fn (string $date): string => (string) (new \DateTimeImmutable($date, $timezone))->getTimestamp();

        foreach ([
            ...$this->defaultSettings(),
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

    /** Git écrit des fins de ligne Windows sur certains postes. */
    private static function script(): string
    {
        return str_replace("\r\n", "\n", (string) file_get_contents(self::FILE));
    }
}
