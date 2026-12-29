<?php

declare(strict_types=1);

namespace App\Resource;

use Symfony\Component\Validator\Constraints as Assert;

/** Ce que l'administrateur règle sur une ressource. Les valeurs par défaut sont celles d'une nouvelle ressource. */
final readonly class RoomDetails
{
    public const BACKGROUND = '#2ECC71';
    public const FOREGROUND = '#000000';
    /** Interdit à tous de réserver pour quelqu'un d'autre, sauf aux administrateurs. */
    private const NOBODY = 5;
    private const HIGHEST_LEVEL = 6;

    /** Une limite de -1 est une absence de limite ; un niveau pour participer de 0 signifie « personne ». */
    public function __construct(
        public string $name = '',
        public string $description = '',
        public int $position = 0,
        public int $minimumLevelToSee = 0,
        public bool $isAvailable = true,
        public bool $hasBookingList = false,
        public bool $isConfidential = false,
        public bool $hasSheet = false,
        public bool $showsComment = false,
        /** La colonne ne peut pas en garder plus : une image insérée dans le texte l'atteint vite. */
        #[Assert\Length(max: 65535, maxMessage: 'La description complète est trop longue. Ajoutez plutôt les images dans les photos de la ressource.', countUnit: Assert\Length::COUNT_BYTES)]
        public string $commentHtml = '',
        public bool $asksDuration = true,
        public int $capacity = 0,
        public int $maxBookingsPerUser = -1,
        public int $maxDaysAhead = -1,
        public int $minMinutesAhead = 0,
        public int $confirmationDays = 0,
        public int $minimumLevelToBookForOthers = self::NOBODY,
        public bool $allowsPast = false,
        public bool $locksBookings = false,
        public bool $isModerated = false,
        public bool $tracksBorrowing = false,
        public bool $tracksKeys = false,
        public int $participantLevel = 0,
        public int $minimumLevelToParticipate = 1,
        public int $defaultMaxParticipants = 0,
        public bool $hasOwnColor = false,
        public string $backgroundColor = self::BACKGROUND,
        public string $textColor = self::FOREGROUND,
        public string $iconColor = self::FOREGROUND,
    ) {
    }

    /** Garde le nom et la limite de réservations, que seul un administrateur du domaine peut changer. */
    public function lockedTo(self $current): self
    {
        return new self(...[...get_object_vars($this), 'name' => $current->name, 'maxBookingsPerUser' => $current->maxBookingsPerUser]);
    }

    /** Ramène les valeurs incohérentes à une valeur qui convient, comme l'ancienne version. */
    public function coherent(): self
    {
        $level = static fn (int $wished, int $lowest, int $default): int => $wished >= $lowest && $wished <= self::HIGHEST_LEVEL ? $wished : $default;

        return new self(...[
            ...get_object_vars($this),
            'minimumLevelToSee' => $level($this->minimumLevelToSee, 0, 0),
            'capacity' => max(0, $this->capacity),
            'maxBookingsPerUser' => max(-1, $this->maxBookingsPerUser),
            'maxDaysAhead' => max(-1, $this->maxDaysAhead),
            'minMinutesAhead' => max(0, $this->minMinutesAhead),
            'confirmationDays' => max(0, $this->confirmationDays),
            'minimumLevelToBookForOthers' => $level($this->minimumLevelToBookForOthers, 2, self::NOBODY),
            // Un visiteur ne peut pas ouvrir une réservation aux participants
            'participantLevel' => 1 === $this->participantLevel ? 0 : $level($this->participantLevel, 0, 0),
            'minimumLevelToParticipate' => $level($this->minimumLevelToParticipate, 0, 0),
            'defaultMaxParticipants' => max(0, $this->defaultMaxParticipants),
            'backgroundColor' => Color::valid($this->backgroundColor, self::BACKGROUND),
            'textColor' => Color::valid($this->textColor, self::FOREGROUND),
            'iconColor' => Color::valid($this->iconColor, self::FOREGROUND),
        ]);
    }
}
