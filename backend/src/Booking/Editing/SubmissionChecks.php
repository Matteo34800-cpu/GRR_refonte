<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Booking\BookingRules;
use App\Booking\CustomField;
use App\Booking\CustomFieldType;
use App\Calendar\Calendars;
use App\Resource\Area;
use App\Resource\DescriptionPolicy;
use App\Resource\Room;
use App\Resource\TitlePolicy;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;

/** Vérifie que la personne a le droit de faire cette réservation à cette heure. Le premier refus arrête la vérification. */
final readonly class SubmissionChecks
{
    public function __construct(private BookingRules $rules, private Calendars $calendars, private Settings $settings)
    {
    }

    public function verify(Submission $submission): void
    {
        $this->verifyDates($submission->occurrences[0], $submission->area());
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

    private function verifyDates(TimeRange $range, Area $area): void
    {
        $firstDay = $range->start->setTime(0, 0);
        // Une fin à minuit appartient à la veille
        $lastMoment = $range->end->modify('-1 second');
        [$opening, $end] = [$this->settings->int('begin_bookings'), $this->settings->int('end_bookings')];
        if ($firstDay->getTimestamp() < $opening || $firstDay->getTimestamp() > $end) {
            $day = static fn (int $time): string => $firstDay->setTimestamp($time)->format('Y-m-d');
            throw new ApiProblem(422, 'nobookings', ['date' => $firstDay->format('Y-m-d'), 'first' => $day($opening), 'last' => $day($end)]);
        }
        if ($this->calendars->isClosed($firstDay, $area) || $this->calendars->isClosed($lastMoment, $area)) {
            throw new ApiProblem(422, 'error_begin_end_date');
        }
        if (!$area->usesPeriods()) {
            // La dernière ligne du planning commence à l'heure de fermeture
            $closing = $lastMoment->setTime($area->closingHour(), $area->closingMinutes(), $area->slotSeconds());
            if ($range->start < $firstDay->setTime($area->openingHour(), 0) || $range->end > $closing) {
                throw new ApiProblem(422, 'error_heure_debut_fin');
            }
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
        $access = $submission->access;
        $start = $occurrence->start->getTimestamp();
        $isPast = !$submission->isSeries() && null !== $submission->existingIn($room)
            ? $this->rules->endsInPast($access, $room, $occurrence->end->getTimestamp())
            : $this->rules->isPast($access, $room, $start);
        $problem = match (true) {
            $isPast => 'booking_in_past',
            !$this->rules->isShortEnough($access, $room, $occurrence->seconds()) => 'duree_max_resa_aera',
            !$this->rules->isSoonEnough($access, $room, $start) => 'error_delais_max_resa_room',
            !$this->rules->isLateEnough($access, $room, $start) => 'error_delais_min_resa_room',
            default => null,
        };
        if (null !== $problem) {
            throw new ApiProblem(422, $problem);
        }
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
