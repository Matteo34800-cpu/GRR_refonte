<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\Editing\FormMode;

/** Formulaire demandé : celui d'une réservation à modifier ou à copier, ou celui d'une nouvelle à une place donnée. */
final readonly class AskedForm
{
    /**
     * @param bool    $copy   dupliquer la réservation « booking »
     * @param bool    $series modifier toute sa série
     * @param ?string $date   au format AAAA-MM-JJ, aujourd'hui par défaut
     * @param ?string $time   au format HH:MM, l'heure d'ouverture par défaut
     * @param ?int    $period créneau intitulé
     */
    public function __construct(
        public ?int $booking = null,
        public bool $copy = false,
        public bool $series = false,
        public ?int $room = null,
        public ?string $date = null,
        public ?string $time = null,
        public ?int $period = null,
    ) {
    }

    public function mode(bool $isInSeries): FormMode
    {
        return match (true) {
            null === $this->booking => FormMode::Create,
            $this->copy => FormMode::Copy,
            $this->series && $isInSeries => FormMode::ChangeSeries,
            default => FormMode::Change,
        };
    }

    public function start(\DateTimeImmutable $today, int $openingHour): \DateTimeImmutable
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $this->date ?? '', $today->getTimezone()) ?: $today;

        return preg_match('/^(\d{1,2}):(\d{2})$/', $this->time ?? '', $time)
            ? $day->setTime((int) $time[1], (int) $time[2])
            : $day->setTime($openingHour, 0);
    }
}
