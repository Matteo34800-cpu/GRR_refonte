<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Shared\Api\ApiProblem;
use App\Shared\Validation\ListOf;
use Symfony\Component\Validator\Constraints as Assert;

/** Formulaire de réservation tel que reçu. */
final readonly class BookingForm
{
    public function __construct(
        /** @var list<int> */
        #[ListOf('int')]
        public array $roomIds = [],
        public string $title = '',
        public string $description = '',
        public string $type = '',
        /** Identifiant ; null si la personne n'a pas eu le choix. */
        public ?string $beneficiary = null,
        public ?ExternalBeneficiary $externalBeneficiary = null,
        #[Assert\Valid]
        public ?MomentForm $start = null,
        #[Assert\Valid]
        public ?MomentForm $end = null,
        public ?DurationInput $duration = null,
        public bool $isAllDay = false,
        /** @var array<int, string> choix multiples séparés par « | » */
        #[ListOf('string')]
        public array $customFields = [],
        public ?\DateTimeImmutable $confirmBefore = null,
        public bool $isConfirmed = false,
        public int $maxParticipants = 0,
        /** Null si la case n'a pas été proposée, comme les deux suivantes. */
        public ?bool $isKeyGiven = null,
        public ?bool $isMailReceived = null,
        public ?bool $isBorrowed = null,
        public bool $notifiesBeneficiary = true,
        public ConflictPolicy $conflicts = ConflictPolicy::Refuse,
        #[Assert\Valid]
        public ?RepetitionForm $repetition = null,
        public bool $changesSeries = false,
    ) {
    }

    #[Assert\IsTrue(message: 'incomplete_date')]
    public function hasStartDay(): bool
    {
        return null !== $this->start?->date;
    }

    #[Assert\IsTrue(message: 'incomplete_end_date')]
    public function hasEndDay(): bool
    {
        return null === $this->end || null !== $this->end->date;
    }

    public function toInput(): BookingInput
    {
        return new BookingInput(
            array_values(array_unique($this->roomIds)),
            $this->title,
            $this->description,
            $this->type,
            $this->beneficiary,
            $this->externalBeneficiary,
            $this->start?->toInput() ?? throw new ApiProblem(422, 'incomplete_date'),
            $this->end?->toInput(),
            $this->duration,
            $this->isAllDay,
            $this->customFields,
            $this->confirmBefore,
            $this->isConfirmed,
            max(0, $this->maxParticipants),
            $this->isKeyGiven,
            $this->isMailReceived,
            $this->isBorrowed,
            $this->notifiesBeneficiary,
            $this->conflicts,
            $this->repetition?->toInput(),
            $this->changesSeries,
        );
    }
}
