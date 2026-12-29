<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Booking\Booking;
use App\Booking\BookingSeries;
use App\Booking\BookingTime;
use App\Booking\CustomField;
use App\Booking\RepetitionRule;
use App\Resource\Area;
use App\Resource\Room;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;

/** Valeurs de départ du formulaire, dans la forme attendue à l'enregistrement. */
final readonly class FormValues
{
    public function __construct(private EntityManagerInterface $entityManager, private BookingTime $time)
    {
    }

    /**
     * @param int|null $period numéro du créneau choisi, si le domaine utilise des créneaux intitulés
     *
     * @return array<string, mixed>
     */
    public function forNew(Room $room, User $user, \DateTimeImmutable $start, ?int $period): array
    {
        $area = $room->area();
        if ($area->usesPeriods()) {
            $start = $start->setTime(12, $period ?? 0);
        }
        $end = $start->modify(\sprintf('+%d seconds', $area->usesPeriods() ? 60 : $area->defaultDuration()));

        return [
            'roomIds' => [$room->id()],
            'title' => '',
            'description' => '',
            'type' => null,
            'beneficiary' => $user->getUserIdentifier(),
            'externalBeneficiary' => null,
            ...$this->times(new TimeRange($start, $end), $area),
            'customFields' => (object) [],
            'confirmBefore' => null,
            'maxParticipants' => null,
            'isKeyGiven' => false,
            'isMailReceived' => false,
            'isBorrowed' => false,
            'repetition' => null,
        ];
    }

    /** @return array<string, mixed> */
    public function from(Booking $booking): array
    {
        $room = $booking->room();
        $external = $booking->externalBeneficiaryName();
        $fields = [];
        foreach ($this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $room->area()->id()]) as $field) {
            $fields[$field->id()] = $booking->customFieldValue($field->id());
        }

        return [
            'roomIds' => [$room->id()],
            'title' => $booking->title(),
            'description' => $booking->description(),
            'type' => $booking->typeLetter(),
            'beneficiary' => '' !== $external ? null : $booking->beneficiaryLogin(),
            'externalBeneficiary' => '' !== $external ? ['name' => $external, 'email' => $booking->externalBeneficiaryEmail()] : null,
            ...$this->times(new TimeRange($this->time->local($booking->start()), $this->time->local($booking->end())), $room->area()),
            'customFields' => (object) $fields,
            'confirmBefore' => null !== $booking->confirmBefore() ? $this->time->day($booking->confirmBefore()) : null,
            'maxParticipants' => $booking->maxParticipants(),
            'isKeyGiven' => $booking->isKeyGiven(),
            'isMailReceived' => $booking->isMailReceived(),
            'isBorrowed' => $booking->isBorrowed(),
            'repetition' => null,
        ];
    }

    /**
     * Contenu de la réservation, avec les heures et la répétition de sa série.
     *
     * @param Booking $first réservation à partir de laquelle la série sera reposée
     *
     * @return array<string, mixed>
     */
    public function fromSeries(Booking $booking, Booking $first): array
    {
        $values = $this->from($booking);
        $series = null !== $booking->seriesId() ? $this->entityManager->find(BookingSeries::class, $booking->seriesId()) : null;
        if (null === $series) {
            return $values;
        }
        $range = new TimeRange($this->time->local($series->start()), $this->time->local($series->end()));

        return [
            ...$values,
            ...$this->times($range->on($this->time->local($first->start())->setTime(0, 0)), $booking->room()->area()),
            'repetition' => [
                'rule' => $series->rule()?->value,
                'weeksInterval' => $series->weeksInterval(),
                'weekdays' => RepetitionRule::Weekly === $series->rule() ? $series->weekdays() : [],
                'rank' => $series->rank(),
                'weekday' => $series->rankedWeekday(),
                'cycleDay' => $booking->cycleDay(),
                'lastDay' => $this->time->day($series->lastDay()),
                'skipsPublicHolidays' => $series->skipsPublicHolidays(),
                'skipsSchoolHolidays' => $series->skipsSchoolHolidays(),
            ],
        ];
    }

    /** @return array{start: array<string, mixed>, end: array<string, mixed>, duration: array{count: float|int, unit: string}} */
    private function times(TimeRange $range, Area $area): array
    {
        return [
            'start' => $this->moment($range->start, $area, 0),
            'end' => $this->moment($range->end, $area, -1),
            'duration' => $this->duration($range, $area),
        ];
    }

    /** @return array{date: string, time: string}|array{date: string, period: int} */
    private function moment(\DateTimeImmutable $moment, Area $area, int $shift): array
    {
        return $area->usesPeriods()
            ? ['date' => $moment->format('Y-m-d'), 'period' => max(0, (int) $moment->format('i') + $shift)]
            : ['date' => $moment->format('Y-m-d'), 'time' => $moment->format('H:i')];
    }

    /**
     * Durée dans une seule unité, la plus grande qui convient : « 1,5 heure », « 2 jours ».
     *
     * @return array{count: float|int, unit: string}
     */
    private function duration(TimeRange $range, Area $area): array
    {
        if ($area->usesPeriods()) {
            return $this->time->duration($range->start->getTimestamp(), $range->end->getTimestamp(), $area)[0];
        }
        $seconds = $range->seconds();
        $isWhole = static fn (DurationUnit $unit): bool => $seconds >= $unit->seconds() && 0 === $seconds % $unit->seconds();
        $unit = match (true) {
            $isWhole(DurationUnit::Weeks) => DurationUnit::Weeks,
            $isWhole(DurationUnit::Days) => DurationUnit::Days,
            $seconds >= DurationUnit::Hours->seconds() => DurationUnit::Hours,
            default => DurationUnit::Minutes,
        };

        return ['count' => round($seconds / $unit->seconds(), 4), 'unit' => $unit->value];
    }
}
