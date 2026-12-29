<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Shared\Api\ApiProblem;
use Symfony\Component\Validator\Constraints as Assert;

/** Jour, puis heure ou numéro du créneau intitulé. */
final readonly class MomentForm
{
    public function __construct(
        public ?\DateTimeImmutable $date = null,
        #[Assert\Regex('/^([01]?\d|2[0-3]):[0-5]\d$/', message: 'heure_invalide')]
        public ?string $time = null,
        public ?int $period = null,
    ) {
    }

    public function toInput(): MomentInput
    {
        return new MomentInput($this->date ?? throw new ApiProblem(422, 'invalid_parameters'), '' === $this->time ? null : $this->time, $this->period);
    }
}
