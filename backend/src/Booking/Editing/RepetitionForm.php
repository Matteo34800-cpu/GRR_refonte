<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Booking\Repetition;
use App\Booking\RepetitionRule;
use App\Shared\Api\ApiProblem;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class RepetitionForm
{
    public function __construct(
        #[Assert\NotNull(message: 'incomplete_date')]
        public ?\DateTimeImmutable $lastDay = null,
        public RepetitionRule $rule = RepetitionRule::Weekly,
        #[Assert\Range(min: 1, max: 5, notInRangeMessage: 'invalid_parameters')]
        public int $weeksInterval = 1,
        /** @var list<int> 0 pour dimanche */
        #[Assert\All([new Assert\Type('int', message: 'invalid_parameters'), new Assert\Range(min: 0, max: 6, notInRangeMessage: 'invalid_parameters')])]
        public array $weekdays = [],
        #[Assert\Range(min: 0, max: Repetition::LAST_RANK, notInRangeMessage: 'invalid_parameters')]
        public int $rank = 0,
        #[Assert\Range(min: 0, max: 6, notInRangeMessage: 'invalid_parameters')]
        public int $weekday = 0,
        public int $cycleDay = 0,
        public bool $skipsPublicHolidays = false,
        public bool $skipsSchoolHolidays = false,
    ) {
    }

    #[Assert\IsTrue(message: 'choose_a_day')]
    public function hasDays(): bool
    {
        return RepetitionRule::Weekly !== $this->rule || [] !== $this->weekdays;
    }

    public function toInput(): Repetition
    {
        return new Repetition(
            $this->rule,
            $this->lastDay ?? throw new ApiProblem(422, 'incomplete_date'),
            $this->weeksInterval,
            array_values(array_unique($this->weekdays)),
            $this->rank,
            $this->weekday,
            $this->cycleDay,
            $this->skipsPublicHolidays,
            $this->skipsSchoolHolidays,
        );
    }
}
