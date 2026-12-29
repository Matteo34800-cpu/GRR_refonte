<?php

declare(strict_types=1);

namespace App\Upgrade;

use App\Installation\Schema;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;

/**
 * Donne à une ancienne base la structure d'une installation neuve. Rien n'est supprimé : une table ou une colonne inconnue reste,
 * et un texte ne raccourcit jamais.
 */
final readonly class SchemaAlignment
{
    public function __construct(private Connection $connection, private Tables $tables, private Schema $schema)
    {
    }

    /** @return list<string> requêtes à exécuter, dans l'ordre */
    public function statements(): array
    {
        $statements = [];
        foreach ($this->schema->definitions() as $table => $definition) {
            $name = $this->tables->name($table);
            $columns = $this->columns($name);
            if ([] === $columns) {
                $statements[] = "CREATE TABLE $name (".implode(', ', $definition).') DEFAULT CHARSET=utf8mb4 COLLATE='.Schema::COLLATION;
            } else {
                array_push($statements, ...$this->alignTable($name, $definition, $columns));
            }
        }

        return $statements;
    }

    /** @return array<string, string> */
    public function defaultSettings(): array
    {
        return $this->schema->defaultSettings();
    }

    /** @return list<string> noms en minuscules ; vide si la table n'existe pas */
    public function columns(string $table): array
    {
        return array_keys($this->lengths($table));
    }

    /**
     * @param list<string> $definition lignes de CREATE TABLE
     * @param list<string> $existing
     *
     * @return list<string>
     */
    private function alignTable(string $table, array $definition, array $existing): array
    {
        $lengths = $this->lengths($table);
        $changes = $keys = [];
        $position = 'FIRST';
        foreach ($definition as $line) {
            if (1 !== preg_match('/^`(\w+)` (.+)$/s', $line, $column)) {
                $keys[] = $line;
                continue;
            }
            [, $name, $type] = $column;
            if (!\in_array(strtolower($name), $existing, true)) {
                $changes[] = "ADD COLUMN $line $position";
            } elseif (!$this->isShorter($type, $lengths[strtolower($name)])) {
                $changes[] = "MODIFY COLUMN $line";
            }
            $position = "AFTER `$name`";
        }

        return [
            "ALTER TABLE $table CONVERT TO CHARACTER SET utf8mb4 COLLATE ".Schema::COLLATION,
            // Une seule requête : une colonne numérotée automatiquement n'existe pas sans sa clé
            "ALTER TABLE $table ".implode(', ', [...$changes, ...$this->keyChanges($table, $keys)]),
        ];
    }

    /** @return array<string, ?int> longueur des textes, par nom de colonne en minuscules */
    private function lengths(string $table): array
    {
        /** @var array<string, string|null> $lengths */
        $lengths = $this->connection->fetchAllKeyValue(
            'SELECT LOWER(COLUMN_NAME), CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            [$table],
        );

        return array_map(static fn (?string $length): ?int => null === $length ? null : (int) $length, $lengths);
    }

    private function isShorter(string $type, ?int $length): bool
    {
        return null !== $length && 1 === preg_match('/^(?:var)?char\s*\(\s*(\d+)\s*\)/i', $type, $match) && (int) $match[1] < $length;
    }

    /**
     * @param list<string> $keys
     *
     * @return list<string>
     */
    private function keyChanges(string $table, array $keys): array
    {
        $indexes = $this->indexes($table);
        $primary = $indexes['PRIMARY'] ?? null;
        unset($indexes['PRIMARY']);
        $changes = [];
        foreach ($keys as $key) {
            $columns = self::keyColumns($key);
            $isPrimary = str_starts_with($key, 'PRIMARY KEY');
            if ($isPrimary ? $columns === $primary : \in_array($columns, $indexes, true)) {
                continue;
            }
            if (!str_starts_with($key, 'KEY') && $this->hasDuplicates($table, $columns)) {
                continue;
            }
            if ($isPrimary && null !== $primary) {
                $changes[] = 'DROP PRIMARY KEY';
            }
            $changes[] = "ADD $key";
        }

        return $changes;
    }

    /**
     * Des doublons empêchent d'ajouter une clé unique : l'application fonctionne sans, mieux vaut continuer.
     *
     * @param list<string> $columns
     */
    private function hasDuplicates(string $table, array $columns): bool
    {
        if ([] !== array_diff($columns, $this->columns($table))) {
            return false;
        }
        $filled = implode(' AND ', array_map(static fn (string $column): string => "`$column` IS NOT NULL", $columns));

        return false !== $this->connection->fetchOne("SELECT 1 FROM $table WHERE $filled GROUP BY `".implode('`, `', $columns).'` HAVING COUNT(*) > 1 LIMIT 1');
    }

    /** @return array<string, list<string>> colonnes de chaque index, en minuscules */
    private function indexes(string $table): array
    {
        $indexes = [];
        foreach ($this->connection->fetchAllAssociative("SHOW INDEX FROM $table") as $row) {
            $indexes[(string) $row['Key_name']][] = strtolower((string) $row['Column_name']);
        }

        return $indexes;
    }

    /** @return list<string> */
    private static function keyColumns(string $key): array
    {
        preg_match_all('/`(\w+)`/', substr($key, (int) strpos($key, '(')), $columns);

        return array_map(strtolower(...), $columns[1]);
    }
}
