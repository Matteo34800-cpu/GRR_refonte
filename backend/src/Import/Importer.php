<?php

declare(strict_types=1);

namespace App\Import;

use App\Shared\Api\ApiProblem;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Ce que l'on peut importer depuis un fichier CSV. Pour ajouter une sorte d'import, il suffit d'une nouvelle classe.
 *
 * Chaque ligne est un tableau de valeurs, par nom de champ. Une colonne absente du fichier n'y figure pas.
 */
#[AutoconfigureTag]
interface Importer
{
    /** Sorte de données, dans la clé de traduction « admin_import_type_… ». */
    public function type(): string;

    /** @return non-empty-list<ImportField> */
    public function fields(): array;

    /** @return non-empty-array<string, list<?string>> champ habituel de chaque colonne, pour chaque format de fichier connu */
    public function formats(): array;

    /** Les lignes deviennent des séries sur une période à choisir. */
    public function needsPeriod(): bool;

    /**
     * Corrige ce qui peut l'être sans rien demander, comme le format des dates.
     *
     * @param array<string, string> $row
     *
     * @return array<string, string>
     */
    public function normalize(array $row): array;

    /**
     * @param array<string, string> $row
     *
     * @throws ApiProblem si la valeur de ce champ ne convient pas
     */
    public function checkField(string $field, array $row, ImportContext $context): void;

    /**
     * Vérifie ce qui dépend de plusieurs champs. N'est appelé que s'ils sont tous corrects.
     *
     * @param array<string, string> $row
     *
     * @throws ApiProblem
     */
    public function checkRow(array $row, ImportContext $context): void;

    /** @param array<string, string> $row */
    public function exists(array $row): bool;

    /** @param array<int, array<string, string>> $rows lignes correctes, par rang */
    public function import(array $rows, ImportContext $context): ImportReport;
}
