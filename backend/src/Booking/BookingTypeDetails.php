<?php

declare(strict_types=1);

namespace App\Booking;

use App\Resource\Color;
use Symfony\Component\Validator\Constraints as Assert;

/** Ce que l'administrateur règle sur un type de réservation. */
final readonly class BookingTypeDetails
{
    /** Tous, gestionnaires et administrateurs, administrateurs seulement. */
    private const LEVELS = [2, 3, 5];

    public function __construct(
        #[Assert\NotBlank(message: 'required')]
        public string $name = '',
        #[Assert\NotBlank(message: 'required')]
        #[Assert\Regex('/^[A-Z]{1,2}$/', message: 'required')]
        public string $letter = '',
        public int $position = 0,
        public int $minimumLevel = 2,
        public string $backgroundColor = '#5EA69A',
        public string $textColor = '#000000',
        public string $iconColor = '#000000',
    ) {
    }

    /** Ramène les valeurs impossibles à celles d'origine. */
    public function coherent(): self
    {
        return new self(
            $this->name,
            $this->letter,
            $this->position,
            \in_array($this->minimumLevel, self::LEVELS, true) ? $this->minimumLevel : self::LEVELS[0],
            Color::valid($this->backgroundColor, '#2ECC71'),
            Color::valid($this->textColor),
            Color::valid($this->iconColor),
        );
    }
}
