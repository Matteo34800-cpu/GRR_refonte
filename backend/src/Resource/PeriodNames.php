<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use Doctrine\DBAL\Connection;

/** Créneaux intitulés d'un domaine (« M1 », « M2 »…), qui remplacent les heures. */
final readonly class PeriodNames
{
    public function __construct(private Connection $connection, private Tables $tables)
    {
    }

    /** @return list<string> vide quand le domaine utilise des heures */
    public function of(Area $area): array
    {
        if (!$area->usesPeriods()) {
            return [];
        }
        /** @var list<string> $names */
        $names = $this->connection->fetchFirstColumn(
            \sprintf('SELECT nom_periode FROM %s WHERE id_area = ? ORDER BY num_periode', $this->tables->name('area_periodes')),
            [$area->id()],
        );

        return array_map(StoredText::decode(...), $names);
    }

    /** @param list<string> $names */
    public function save(Area $area, array $names): void
    {
        $table = $this->tables->name('area_periodes');
        $this->connection->delete($table, ['id_area' => $area->id()]);
        foreach ($names as $number => $name) {
            $this->connection->insert($table, ['id_area' => $area->id(), 'num_periode' => $number, 'nom_periode' => StoredText::encode($name, 100)]);
        }
    }
}
