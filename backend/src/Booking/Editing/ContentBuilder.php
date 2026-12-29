<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Access\AccessLevel;
use App\Booking\Booking;
use App\Booking\BookingContent;
use App\Booking\CustomField;
use App\Resource\DescriptionPolicy;
use App\Resource\Room;
use App\Settings\Settings;
use App\User\User;

/** Transforme la saisie en contenu de réservation. Ce que la personne n'a pas le droit de choisir garde sa valeur. */
final readonly class ContentBuilder
{
    public function __construct(private Settings $settings)
    {
    }

    /** @param list<CustomField> $fields champs additionnels du domaine */
    public function build(Submission $submission, Room $room, array $fields): BookingContent
    {
        $input = $submission->input;
        $existing = $submission->existingIn($room);
        $level = $submission->access->levelOn($room);
        $isManager = $level->atLeast(AccessLevel::RoomManager);
        $customFields = [];
        foreach ($fields as $field) {
            $customFields[$field->id()] = $input->customFields[$field->id()] ?? '';
        }
        $setsParticipants = $room->acceptsParticipants() && $level->atLeast($room->participantLevel());
        [$beneficiary, $externalName, $externalEmail] = $this->beneficiary($input, $existing, $submission->user);

        return new BookingContent(
            $input->title,
            DescriptionPolicy::Hidden === $room->area()->descriptionPolicy() ? $existing?->description() ?? '' : $input->description,
            $input->type,
            $beneficiary,
            $externalName,
            $externalEmail,
            $customFields,
            $setsParticipants ? $input->maxParticipants : $existing?->maxParticipants() ?? 0,
            $room->tracksKeys() && null !== $input->isKeyGiven ? $input->isKeyGiven : $existing?->isKeyGiven() ?? false,
            $this->settings->bool('show_courrier') && null !== $input->isMailReceived ? $input->isMailReceived : $existing?->isMailReceived() ?? false,
            $isManager && $room->tracksBorrowing() && null !== $input->isBorrowed ? $input->isBorrowed : $existing?->isBorrowed() ?? false,
            $this->confirmBefore($input, $existing, $room, $submission),
        );
    }

    /** @return array{string, string, string} identifiant, puis nom et adresse d'une personne extérieure */
    private function beneficiary(BookingInput $input, ?Booking $existing, User $user): array
    {
        return match (true) {
            null !== $input->externalBeneficiary => ['', $input->externalBeneficiary->name, $input->externalBeneficiary->email],
            null !== $input->beneficiary => [strtoupper($input->beneficiary), '', ''],
            null !== $existing => [$existing->beneficiaryLogin(), $existing->externalBeneficiaryName(), $existing->externalBeneficiaryEmail()],
            default => [$user->getUserIdentifier(), '', ''],
        };
    }

    /** La date limite se choisit à la création ; ensuite on peut seulement confirmer. */
    private function confirmBefore(BookingInput $input, ?Booking $existing, Room $room, Submission $submission): ?\DateTimeImmutable
    {
        if ($input->isConfirmed || 0 === $room->confirmationDays()) {
            return null;
        }
        if (null === $existing) {
            return $input->confirmBefore;
        }

        return null === $existing->confirmBefore() ? null : $submission->occurrences[0]->start->setTimestamp($existing->confirmBefore());
    }
}
