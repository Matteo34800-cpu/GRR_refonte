<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Booking\BookingRules;
use App\Booking\CustomField;
use App\Booking\CustomFieldType;
use App\Resource\DescriptionPolicy;
use App\Resource\Room;
use App\Resource\TitlePolicy;
use App\Shared\Api\ApiProblem;

/** Vérifie que la personne a le droit de faire cette réservation à cette heure. Le premier refus arrête la vérification. */
final readonly class SubmissionChecks
{
    public function __construct(private BookingRules $rules, private PlaceChecks $places)
    {
    }

    public function verify(Submission $submission): void
    {
        $this->places->verifyOpening($submission->occurrences[0], $submission->area());
        foreach ($submission->rooms as $room) {
            $this->verifyRights($submission, $room);
            $this->verifySeries($submission, $room);
            foreach ($submission->occurrences as $occurrence) {
                $this->verifyTime($submission, $room, $occurrence);
            }
        }
        $this->verifyQuotas($submission);
    }

    /** Textes obligatoires : vérifiés seulement à l'enregistrement, pour ne pas gêner la saisie. */
    public function verifyRequiredTexts(Submission $submission, CustomField ...$fields): void
    {
        $input = $submission->input;
        $area = $submission->area();
        $isIncomplete = TitlePolicy::Optional !== $area->titlePolicy() && '' === $input->title
            || DescriptionPolicy::Required === $area->descriptionPolicy() && '' === $input->description
            || null !== $input->externalName && '' === $input->externalName;
        foreach ($fields as $field) {
            $value = $input->customFields[$field->id()] ?? '';
            $isIncomplete = $isIncomplete || $field->isRequired() && '' === $value;
            if (CustomFieldType::Number === $field->type() && !preg_match('/^\d*\.?\d*$/', $value)) {
                throw new ApiProblem(422, 'is_not_numeric', ['field' => $field->name()]);
            }
        }
        if ($isIncomplete) {
            throw new ApiProblem(422, 'required');
        }
        if ('' !== $input->externalEmail && !filter_var($input->externalEmail, \FILTER_VALIDATE_EMAIL)) {
            throw new ApiProblem(422, 'invalid_owner_email_address');
        }
    }

    private function verifyRights(Submission $submission, Room $room): void
    {
        if (!$this->rules->isOpenTo($submission->access, $room)) {
            throw new ApiProblem(403, 'booking_room_out');
        }
        $input = $submission->input;
        $existing = $submission->existingIn($room);
        $isForSelf = null === $input->externalName
            && (null === $input->beneficiary || strtoupper($input->beneficiary) === $submission->user->getUserIdentifier());
        $isUnchanged = null !== $existing
            && $input->beneficiary === $existing->beneficiaryLogin()
            && ($input->externalName ?? '') === $existing->externalBeneficiaryName();
        if (!$isForSelf && !$isUnchanged && !$this->rules->canBookForOthers($submission->access, $room)) {
            throw new ApiProblem(403, 'error_qui_peut_reserver_pour');
        }
    }

    private function verifySeries(Submission $submission, Room $room): void
    {
        if (!$submission->isSeries()) {
            return;
        }
        $first = $submission->occurrences[0];
        $last = $submission->occurrences[\count($submission->occurrences) - 1];
        if (isset($submission->occurrences[1]) && $submission->occurrences[1]->start < $first->end) {
            throw new ApiProblem(422, 'error_chevauchement');
        }
        $maxDays = $this->rules->maxSeriesDays($submission->access, $room);
        $days = (int) $first->start->setTime(0, 0)->diff($last->start->setTime(0, 0))->days;
        if (null !== $maxDays && (0 === $maxDays || $days > $maxDays)) {
            throw new ApiProblem(422, 'error_duree_max_periodicite', ['days' => $maxDays]);
        }
    }

    private function verifyTime(Submission $submission, Room $room, TimeRange $occurrence): void
    {
        $isChanged = !$submission->isSeries() && null !== $submission->existingIn($room);
        $this->places->verifyDelays($occurrence, $room, $submission->access, $isChanged);
        $confirmBefore = $submission->existingIn($room)?->confirmBefore() ?? $submission->input->confirmBefore?->getTimestamp();
        if ($room->confirmationDays() > 0 && !$submission->input->isConfirmed && null !== $confirmBefore
            && $confirmBefore >= $occurrence->start->setTime(0, 0)->getTimestamp()) {
            throw new ApiProblem(422, 'error_date_confirm_reservation');
        }
    }

    private function verifyQuotas(Submission $submission): void
    {
        $new = static fn (Room $room): int => max(0, \count($submission->occurrences) - \count($submission->freedIn($room)));
        $total = array_sum(array_map($new, $submission->rooms));
        foreach ($submission->rooms as $room) {
            if ($total > 0 && !$this->rules->isUnderQuota($submission->user, $submission->access, $room, $new($room), $total)) {
                throw new ApiProblem(403, 'accessdeniedtoomanybooking');
            }
        }
    }
}
