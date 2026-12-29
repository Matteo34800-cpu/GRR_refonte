<?php

declare(strict_types=1);

namespace App\Import;

use App\Booking\BookingContent;
use App\Booking\BookingTypeRepository;
use App\Booking\Bulk\BulkBooking;
use App\Booking\Editing\PlaceChecks;
use App\Booking\Editing\TimeRange;
use App\Booking\Repetition;
use App\Booking\RepetitionCalendar;
use App\Booking\RepetitionRule;
use App\Resource\RoomRepository;
use App\Shared\Api\ApiProblem;

/** Emploi du temps d'UnDeuxTemps : chaque cours devient une réservation toutes les semaines de la période. */
final readonly class TimetableImporter implements Importer
{
    private const TEXT_LENGTH = 255;
    private const TITLE_LENGTH = 80;
    private const DEFAULT_TYPE = 'A';
    private const MAX_OCCURRENCES = 365;

    public function __construct(private RoomRepository $rooms, private BookingTypeRepository $types, private RepetitionCalendar $calendar, private PlaceChecks $places, private BulkBooking $bookings)
    {
    }

    public function type(): string
    {
        return 'reservations';
    }

    public function fields(): array
    {
        return [
            new ImportField('udt_jour', isRequired: true),
            new ImportField('udt_horaire', isRequired: true),
            new ImportField('udt_classe'),
            new ImportField('udt_discipline'),
            new ImportField('udt_enseignant'),
            new ImportField('udt_salle', isRequired: true),
        ];
    }

    public function formats(): array
    {
        return ['undeuxtemps' => array_map(static fn (ImportField $field): string => $field->name, $this->fields())];
    }

    public function needsPeriod(): bool
    {
        return true;
    }

    public function normalize(array $row): array
    {
        foreach (['udt_salle' => mb_strtoupper(...), 'udt_horaire' => mb_strtolower(...)] as $field => $change) {
            if (isset($row[$field])) {
                $row[$field] = $change($row[$field]);
            }
        }
        if (isset($row['udt_classe'])) {
            // Excel transforme une classe comme 2E1 en 2,00E+01
            $row['udt_classe'] = str_replace(',00E+0', 'E', strtoupper($row['udt_classe']));
        }

        return $row;
    }

    public function checkField(string $field, array $row, ImportContext $context): void
    {
        $value = $row[$field];
        $problem = match (true) {
            'udt_jour' === $field => null === TimetableSlot::weekday($value) ? 'admin_import_err_jour' : null,
            'udt_horaire' === $field => null === TimetableSlot::hours($value) ? 'admin_import_err_horaire' : null,
            'udt_salle' === $field => null === $this->rooms->named($value) ? 'admin_import_err_ressource' : null,
            'udt_discipline' === $field && 'repas' === strtolower($value) => 'admin_import_err_repas',
            mb_strlen($value) > self::TEXT_LENGTH => 'admin_import_err_max',
            default => null,
        };
        if (null !== $problem) {
            throw new ApiProblem(422, $problem, ['%n%' => self::TEXT_LENGTH]);
        }
    }

    public function checkRow(array $row, ImportContext $context): void
    {
    }

    public function exists(array $row): bool
    {
        return false;
    }

    public function import(array $rows, ImportContext $context): ImportReport
    {
        if (null === $context->firstDay || null === $context->lastDay) {
            throw new ApiProblem(422, 'admin_import_periode_absente');
        }
        $letters = array_keys($this->types->byLetter());
        $type = \in_array(self::DEFAULT_TYPE, $letters, true) ? self::DEFAULT_TYPE : (string) ($letters[0] ?? '');
        $report = new ImportReport(\count($rows));
        $total = ['series' => 0, 'bookings' => 0, 'deleted' => 0];
        foreach (TimetableSlot::merge(array_values(array_map(self::slot(...), $rows))) as $slot) {
            try {
                [$created, $deleted] = $this->createSeries($slot, $type, $context, $context->firstDay, $context->lastDay);
                $total = ['series' => $total['series'] + 1, 'bookings' => $total['bookings'] + $created, 'deleted' => $total['deleted'] + $deleted];
            } catch (ApiProblem $problem) {
                $report->fail($problem, weekday: $slot->weekday, label: self::describe($slot));
            }
        }
        $report->timetable = $total;

        return $report;
    }

    /** @return array{int, int} nombre de réservations créées, et supprimées pour leur faire place */
    private function createSeries(TimetableSlot $slot, string $type, ImportContext $context, \DateTimeImmutable $firstDay, \DateTimeImmutable $lastDay): array
    {
        $room = $this->rooms->named($slot->room) ?? throw new ApiProblem(422, 'admin_import_err_ressource');
        $first = $firstDay->modify(\sprintf('+%d days', ($slot->weekday - (int) $firstDay->format('w') + 7) % 7));
        $repetition = new Repetition(RepetitionRule::Weekly, $lastDay, weekdays: [$slot->weekday]);
        $days = $this->calendar->days($repetition, $first, $room->area());
        if ([] === $days) {
            throw new ApiProblem(422, 'admin_import_err_aucune_date');
        }
        if (\count($days) > self::MAX_OCCURRENCES) {
            throw new ApiProblem(422, 'too_may_entrys');
        }
        $ranges = array_map(static fn (\DateTimeImmutable $day): TimeRange => new TimeRange($day->setTime(0, $slot->start), $day->setTime(0, $slot->end)), $days);
        $this->places->verifyOpening($ranges[0], $room->area());
        $content = new BookingContent(mb_substr($slot->title(), 0, self::TITLE_LENGTH), $slot->teacher, $type, $context->user->getUserIdentifier());

        return [\count($ranges), $this->bookings->createSeries($room, $repetition, $ranges, $content, $context->user)];
    }

    /** @param array<string, string> $row */
    private static function slot(array $row): TimetableSlot
    {
        [$start, $end] = TimetableSlot::hours($row['udt_horaire']) ?? [0, 0];

        return new TimetableSlot((int) TimetableSlot::weekday($row['udt_jour']), $row['udt_salle'], $start, $end, [$row['udt_classe'] ?? ''], $row['udt_discipline'] ?? '', $row['udt_enseignant'] ?? '');
    }

    private static function describe(TimetableSlot $slot): string
    {
        return \sprintf('%dh%02d-%dh%02d %s', intdiv($slot->start, 60), $slot->start % 60, intdiv($slot->end, 60), $slot->end % 60, $slot->room);
    }
}
