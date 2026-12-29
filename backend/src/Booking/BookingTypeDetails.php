<?php

declare(strict_types=1);

namespace App\Booking;

use App\Resource\Color;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

/** Ce que l'administrateur règle sur un type de réservation. */
final readonly class BookingTypeDetails
{
    /** Tous, gestionnaires et administrateurs, administrateurs seulement. */
    private const LEVELS = [2, 3, 5];

    public function __construct(
        public string $name = '',
        public string $letter = '',
        public int $position = 0,
        public int $minimumLevel = 2,
        public string $backgroundColor = '#5EA69A',
        public string $textColor = '#000000',
        public string $iconColor = '#000000',
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        $level = $payload->int('minimumLevel');
        $details = new self(
            name: $payload->string('name'),
            letter: $payload->string('letter'),
            position: $payload->int('position'),
            minimumLevel: \in_array($level, self::LEVELS, true) ? $level : self::LEVELS[0],
            backgroundColor: Color::valid($payload->string('backgroundColor'), '#2ECC71'),
            textColor: Color::valid($payload->string('textColor')),
            iconColor: Color::valid($payload->string('iconColor')),
        );
        if ('' === $details->name || 1 !== preg_match('/^[A-Z]{1,2}$/', $details->letter)) {
            throw new ApiProblem(422, 'required');
        }

        return $details;
    }
}
