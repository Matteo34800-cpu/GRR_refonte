<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Booking\Repetition;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

/** Ce que la personne a saisi dans le formulaire, avant toute vérification des droits. */
final readonly class BookingInput
{
    /**
     * @param list<int>          $roomIds
     * @param string|null        $beneficiary   identifiant ; null si la personne n'a pas eu le choix
     * @param array<int, string> $customFields  choix multiples séparés par « | »
     * @param bool|null          $isKeyGiven    null si la case n'a pas été proposée, comme les deux suivantes
     * @param bool               $changesSeries la modification remplace toute la série, pas une seule réservation
     */
    public function __construct(
        public array $roomIds,
        public string $title,
        public string $description,
        public string $type,
        public ?string $beneficiary,
        public ?string $externalName,
        public string $externalEmail,
        public MomentInput $start,
        public ?MomentInput $end,
        public ?DurationInput $duration,
        public bool $isAllDay,
        public array $customFields,
        public ?\DateTimeImmutable $confirmBefore,
        public bool $isConfirmed,
        public int $maxParticipants,
        public ?bool $isKeyGiven,
        public ?bool $isMailReceived,
        public ?bool $isBorrowed,
        public bool $notifiesBeneficiary,
        public ConflictPolicy $conflictPolicy,
        public ?Repetition $repetition,
        public bool $changesSeries,
    ) {
    }

    public static function fromPayload(Payload $payload, \DateTimeZone $timezone): self
    {
        $external = $payload->child('externalBeneficiary');
        $duration = $payload->child('duration');
        $end = $payload->child('end');
        $repetition = $payload->child('repetition');

        return new self(
            $payload->ints('roomIds'),
            $payload->string('title'),
            $payload->string('description'),
            $payload->string('type'),
            $payload->optionalString('beneficiary'),
            $external?->string('name'),
            $external?->string('email') ?? '',
            MomentInput::fromPayload($payload->child('start') ?? throw new ApiProblem(422, 'incomplete_date'), $timezone, 'incomplete_date'),
            $end ? MomentInput::fromPayload($end, $timezone, 'incomplete_end_date') : null,
            $duration ? DurationInput::fromPayload($duration) : null,
            $payload->bool('isAllDay'),
            $payload->stringsById('customFields'),
            $payload->date('confirmBefore', $timezone),
            $payload->bool('isConfirmed'),
            max(0, $payload->int('maxParticipants')),
            $payload->optionalBool('isKeyGiven'),
            $payload->optionalBool('isMailReceived'),
            $payload->optionalBool('isBorrowed'),
            $payload->bool('notifiesBeneficiary', true),
            ConflictPolicy::tryFrom($payload->string('conflicts', 'refuse')) ?? throw new ApiProblem(400, 'invalid_parameters'),
            $repetition ? Repetition::fromPayload($repetition, $timezone) : null,
            $payload->bool('changesSeries'),
        );
    }
}
