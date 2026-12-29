<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

/** Ce que l'administrateur règle sur une ressource. Les valeurs par défaut sont celles d'une nouvelle ressource. */
final readonly class RoomDetails
{
    public const BACKGROUND = '#2ECC71';
    public const FOREGROUND = '#000000';
    /** Interdit à tous de réserver pour quelqu'un d'autre, sauf aux administrateurs. */
    private const NOBODY = 5;
    private const HIGHEST_LEVEL = 6;
    private const MAX_COMMENT_BYTES = 65535;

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

    /** @param ?self $locked garde le nom et la limite de réservations, que seul un administrateur du domaine peut changer */
    public static function fromPayload(Payload $payload, ?self $locked = null): self
    {
        $level = static fn (string $name, int $lowest, int $default): int => \in_array($payload->int($name, $default), range($lowest, self::HIGHEST_LEVEL), true)
            ? $payload->int($name, $default)
            : $default;

        // La colonne ne peut pas en garder plus : une image insérée dans le texte l'atteint vite
        if (\strlen($payload->string('commentHtml')) > self::MAX_COMMENT_BYTES) {
            throw new ApiProblem(422, 'La description complète est trop longue. Ajoutez plutôt les images dans les photos de la ressource.');
        }

        return new self(
            name: null === $locked ? $payload->string('name') : $locked->name,
            description: $payload->string('description'),
            position: $payload->int('position'),
            minimumLevelToSee: $level('minimumLevelToSee', 0, 0),
            isAvailable: $payload->bool('isAvailable', true),
            hasBookingList: $payload->bool('hasBookingList'),
            isConfidential: $payload->bool('isConfidential'),
            hasSheet: $payload->bool('hasSheet'),
            showsComment: $payload->bool('showsComment'),
            commentHtml: $payload->string('commentHtml'),
            asksDuration: $payload->bool('asksDuration', true),
            capacity: max(0, $payload->int('capacity')),
            maxBookingsPerUser: null === $locked ? max(-1, $payload->int('maxBookingsPerUser', -1)) : $locked->maxBookingsPerUser,
            maxDaysAhead: max(-1, $payload->int('maxDaysAhead', -1)),
            minMinutesAhead: max(0, $payload->int('minMinutesAhead')),
            confirmationDays: max(0, $payload->int('confirmationDays')),
            minimumLevelToBookForOthers: $level('minimumLevelToBookForOthers', 2, self::NOBODY),
            allowsPast: $payload->bool('allowsPast'),
            locksBookings: $payload->bool('locksBookings'),
            isModerated: $payload->bool('isModerated'),
            tracksBorrowing: $payload->bool('tracksBorrowing'),
            tracksKeys: $payload->bool('tracksKeys'),
            // Un visiteur ne peut pas ouvrir une réservation aux participants
            participantLevel: 1 === $payload->int('participantLevel') ? 0 : $level('participantLevel', 0, 0),
            minimumLevelToParticipate: $level('minimumLevelToParticipate', 0, 0),
            defaultMaxParticipants: max(0, $payload->int('defaultMaxParticipants')),
            hasOwnColor: $payload->bool('hasOwnColor'),
            backgroundColor: Color::valid($payload->string('backgroundColor'), self::BACKGROUND),
            textColor: Color::valid($payload->string('textColor'), self::FOREGROUND),
            iconColor: Color::valid($payload->string('iconColor'), self::FOREGROUND),
        );
    }
}
