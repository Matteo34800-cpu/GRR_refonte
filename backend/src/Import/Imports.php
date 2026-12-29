<?php

declare(strict_types=1);

namespace App\Import;

use App\Shared\Api\ApiProblem;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/** Contrôle puis enregistre les lignes d'un fichier, quelle que soit la sorte de données. */
final readonly class Imports
{
    /** @param iterable<Importer> $importers */
    public function __construct(#[AutowireIterator(Importer::class)] private iterable $importers)
    {
    }

    /** @return list<Importer> */
    public function importers(): array
    {
        return array_values([...$this->importers]);
    }

    public function importer(string $type, string $format): Importer
    {
        foreach ($this->importers as $importer) {
            if ($importer->type() === $type && isset($importer->formats()[$format])) {
                return $importer;
            }
        }

        throw new ApiProblem(422, 'admin_import_type_inconnu');
    }

    /**
     * Nomme les valeurs d'une ligne d'après les colonnes choisies.
     *
     * @param array<int, string> $columns champ de chaque colonne à lire
     * @param list<string>       $cells
     *
     * @return array<string, string>
     */
    public function read(Importer $importer, array $columns, array $cells): array
    {
        return $importer->normalize(array_combine($columns, array_map(static fn (int $column): string => trim($cells[$column] ?? ''), array_keys($columns))));
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, ApiProblem> par champ
     */
    public function problems(Importer $importer, array $row, ImportContext $context): array
    {
        $problems = [];
        foreach ($importer->fields() as $field) {
            if (!isset($row[$field->name])) {
                continue;
            }
            try {
                if ($field->isRequired && '' === $row[$field->name]) {
                    throw new ApiProblem(422, 'admin_import_err_obligatoire');
                }
                $importer->checkField($field->name, $row, $context);
            } catch (ApiProblem $problem) {
                $problems[$field->name] = $problem;
            }
        }
        if ([] === $problems) {
            try {
                $importer->checkRow($row, $context);
            } catch (ApiProblem $problem) {
                $problems[$importer->fields()[0]->name] = $problem;
            }
        }

        return $problems;
    }
}
