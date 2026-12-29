<?php

declare(strict_types=1);

namespace App\Import;

use App\Shared\Api\ApiProblem;

/** Ce qui a été importé, et ce qui n'a pas pu l'être. */
final class ImportReport implements \JsonSerializable
{
    /** @var list<array{line: ?int, weekday: ?int, label: string, error: string, params: array<string, string|int>}> */
    private array $failures = [];

    /** @param array{series: int, bookings: int, deleted: int}|null $timetable séries créées par un emploi du temps */
    public function __construct(public int $imported = 0, public ?array $timetable = null)
    {
    }

    /** @param ?int $row rang de la ligne à partir de 0, sinon $weekday et $label disent ce qui a échoué */
    public function fail(ApiProblem $problem, ?int $row = null, ?int $weekday = null, string $label = ''): void
    {
        $this->failures[] = ['line' => $row, 'weekday' => $weekday, 'label' => $label, 'error' => $problem->getMessage(), 'params' => $problem->params];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['imported' => $this->imported, 'timetable' => $this->timetable, 'failures' => $this->failures];
    }
}
