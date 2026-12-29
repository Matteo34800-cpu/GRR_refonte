<?php

declare(strict_types=1);

namespace App\Report;

/** Nombre de réservations et temps réservé, par ligne (bénéficiaire, type…) et par ressource. */
final class ReportSummary
{
    /** @var array<int, array{area: string, room: string}> par ressource */
    private array $columns = [];

    /** @var array<string, array<int, array{count: int, amount: float}>> par ligne puis par ressource */
    private array $cells = [];

    /** @param bool $countsPeriods créneaux intitulés au lieu d'heures */
    public function __construct(private readonly bool $countsPeriods)
    {
    }

    public function add(int $roomId, string $area, string $room, string $line, float $amount): void
    {
        $this->columns[$roomId] ??= ['area' => $area, 'room' => $room];
        $cell = $this->cells[$line][$roomId] ?? ['count' => 0, 'amount' => 0.0];
        $this->cells[$line][$roomId] = ['count' => $cell['count'] + 1, 'amount' => $cell['amount'] + $amount];
    }

    /** @return array<string, mixed>|null null si rien n'a été compté */
    public function toArray(): ?array
    {
        if ([] === $this->cells) {
            return null;
        }
        ksort($this->cells, SORT_NATURAL | SORT_FLAG_CASE);
        $rooms = array_keys($this->columns);

        return [
            'countsPeriods' => $this->countsPeriods,
            'columns' => array_values($this->columns),
            'lines' => array_map(static fn (int|string $label, array $cells): array => [
                'label' => (string) $label,
                'cells' => array_map(static fn (int $room): ?array => $cells[$room] ?? null, $rooms),
                'total' => self::total($cells),
            ], array_keys($this->cells), $this->cells),
            'totals' => array_map(fn (int $room): array => self::total(array_column($this->cells, $room)), $rooms),
            'grandTotal' => self::total(array_merge(...array_values(array_map(array_values(...), $this->cells)))),
        ];
    }

    /**
     * @param array<int, array{count: int, amount: float}> $cells
     *
     * @return array{count: int, amount: float}
     */
    private static function total(array $cells): array
    {
        return ['count' => array_sum(array_column($cells, 'count')), 'amount' => (float) array_sum(array_column($cells, 'amount'))];
    }
}
