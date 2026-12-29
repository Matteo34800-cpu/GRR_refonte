<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

final readonly class DurationInput
{
    private function __construct(public float $count, public DurationUnit $unit)
    {
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self($payload->number('count'), DurationUnit::tryFrom($payload->string('unit')) ?? throw new ApiProblem(400, 'invalid_parameters'));
    }

    public function seconds(): int
    {
        return (int) round($this->count * $this->unit->seconds());
    }
}
