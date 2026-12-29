<?php

declare(strict_types=1);

namespace App\Maintenance;

use Doctrine\DBAL\Connection;

/** Tables de GRR dans la base, y compris celles des modules. */
final readonly class DatabaseTables
{
    public function __construct(private Connection $connection, private string $tablePrefix)
    {
    }

    /** @return list<string> noms complets */
    public function names(): array
    {
        /** @var list<string> $names */
        $names = $this->connection->fetchFirstColumn('SHOW TABLES LIKE ?', [addcslashes($this->tablePrefix, '_%\\').'\\_%']);

        return $names;
    }

    /** @return list<array{name: string, count: int}> nombre de lignes de chacune */
    public function counts(): array
    {
        return array_map(fn (string $name): array => ['name' => $name, 'count' => (int) $this->connection->fetchOne("SELECT COUNT(*) FROM `$name`")], $this->names());
    }

    public function serverVersion(): string
    {
        return (string) $this->connection->fetchOne('SELECT VERSION()');
    }
}
