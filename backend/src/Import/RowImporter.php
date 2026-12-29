<?php

declare(strict_types=1);

namespace App\Import;

use App\Shared\Api\ApiProblem;

/** Import où chaque ligne est indépendante des autres. */
abstract readonly class RowImporter implements Importer
{
    protected const GRR_FORMAT = 'grr_standard';

    public function formats(): array
    {
        return [self::GRR_FORMAT => array_map(static fn (ImportField $field): string => $field->name, $this->fields())];
    }

    public function needsPeriod(): bool
    {
        return false;
    }

    public function normalize(array $row): array
    {
        return $row;
    }

    public function checkRow(array $row, ImportContext $context): void
    {
    }

    /**
     * @param array<string, string> $row
     *
     * @throws ApiProblem
     */
    abstract protected function save(array $row, ImportContext $context): void;

    public function import(array $rows, ImportContext $context): ImportReport
    {
        $report = new ImportReport();
        foreach ($rows as $index => $row) {
            try {
                $this->save($row, $context);
                ++$report->imported;
            } catch (ApiProblem $problem) {
                $report->fail($problem, $index);
            }
        }

        return $report;
    }

    /** @throws ApiProblem */
    final protected static function checkLength(string $value, int $max): void
    {
        if (mb_strlen($value) > $max) {
            throw new ApiProblem(422, 'admin_import_err_max', ['%n%' => $max]);
        }
    }

    /**
     * @param list<string> $allowed
     *
     * @throws ApiProblem
     */
    final protected static function checkChoice(string $value, array $allowed): void
    {
        if (!\in_array(strtolower($value), $allowed, true)) {
            throw new ApiProblem(422, 'admin_import_err_valeur_attendue', ['%valeurs%' => implode(', ', $allowed)]);
        }
    }
}
