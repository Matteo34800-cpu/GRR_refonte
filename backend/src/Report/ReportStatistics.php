<?php

declare(strict_types=1);

namespace App\Report;

use App\Booking\Booking;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Resource\PeriodNames;

/** Résume les réservations trouvées. Les domaines à créneaux intitulés sont comptés à part. */
final readonly class ReportStatistics
{
    private const MINUTES_PER_DAY = 1440;

    public function __construct(private BookingTypeRepository $types, private PeriodNames $periodNames)
    {
    }

    /**
     * @param list<Booking> $bookings
     *
     * @return list<array<string, mixed>>
     */
    public function summarize(array $bookings, ReportCriteria $criteria): array
    {
        if (null === $criteria->groupBy) {
            return [];
        }
        $summaries = ['hours' => new ReportSummary(false), 'periods' => new ReportSummary(true)];
        $periodCounts = [];
        foreach ($bookings as $booking) {
            $room = $booking->room();
            $area = $room->area();
            $seconds = min($booking->end(), $criteria->end->getTimestamp()) - max($booking->start(), $criteria->start->getTimestamp());
            $amount = $area->usesPeriods()
                ? self::periods(intdiv($seconds, 60), $periodCounts[$area->id()] ??= max(1, \count($this->periodNames->of($area))))
                : $seconds / 3600;
            $summaries[$area->usesPeriods() ? 'periods' : 'hours']->add($room->id(), $area->name(), $room->name(), $this->line($booking, $criteria->groupBy), $amount);
        }

        return array_values(array_filter(array_map(static fn (ReportSummary $summary): ?array => $summary->toArray(), $summaries)));
    }

    /** Un créneau intitulé est enregistré comme une minute à partir de midi : le lendemain compte pour tous les créneaux du jour. */
    private static function periods(int $minutes, int $perDay): int
    {
        return $minutes < self::MINUTES_PER_DAY ? $minutes : $minutes % $perDay + intdiv($minutes, self::MINUTES_PER_DAY) * $perDay;
    }

    /** Vide quand la réservation ne porte pas cette information. */
    private function line(Booking $booking, ReportField|CustomField $groupBy): string
    {
        return match (true) {
            $groupBy instanceof CustomField => $booking->customFieldValue($groupBy->id()),
            ReportField::Title === $groupBy => $booking->title(),
            ReportField::Type === $groupBy => ($this->types->byLetter()[$booking->typeLetter()] ?? null)?->name() ?? '',
            default => $booking->beneficiaryLogin(),
        };
    }
}
