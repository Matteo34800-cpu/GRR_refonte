<?php

declare(strict_types=1);

namespace App\Booking;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Planning\BookingPresenter;
use App\Settings\Settings;
use App\User\PersonPresenter;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;

/** Fiche complète d'une réservation, avec ce que la personne qui la lit peut en faire. */
final readonly class BookingSheet
{
    public function __construct(
        private BookingRepository $bookings,
        private BookingTypeRepository $types,
        private BookingRules $rules,
        private BookingTime $time,
        private BookingPresenter $planningPresenter,
        private PersonPresenter $people,
        private EntityManagerInterface $entityManager,
        private Participants $participants,
        private Attachments $attachments,
        private Lending $lending,
        private Moderation $moderation,
        private ModerationDecisions $decisions,
        private ConfirmationLetter $confirmation,
        private Settings $settings,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(Booking $booking, ?User $user, UserAccess $access): array
    {
        $room = $booking->room();
        $area = $room->area();
        $level = $access->levelOn($room);
        $isForAnother = strtoupper($booking->beneficiaryLogin()) !== strtoupper($booking->creatorLogin());

        return [
            'id' => $booking->id(),
            'title' => $this->planningPresenter->showsTitle($level) ? $booking->title() : null,
            'description' => $booking->description(),
            'area' => ['id' => $area->id(), 'name' => $area->name()],
            'room' => ['id' => $room->id(), 'name' => $room->name()],
            'usesPeriods' => $area->usesPeriods(),
            'start' => $this->time->start($booking->start(), $area),
            'end' => $this->time->end($booking->end(), $area),
            'duration' => $this->time->duration($booking->start(), $booking->end(), $area),
            'type' => ($this->types->byLetter()[$booking->typeLetter()] ?? null)?->name() ?? "?{$booking->typeLetter()}?",
            'beneficiary' => $isForAnother ? $this->beneficiary($booking, $level) : null,
            'creator' => $this->people->account($booking->creatorLogin(), $level),
            'isBorrowed' => $room->tracksBorrowing() && ($this->bookings->currentBorrowings([$room])[$room->id()] ?? null) === $booking->id(),
            'updated' => $this->time->clock($booking->updatedAt()->getTimestamp(), $area),
            'customFields' => $this->customFields($booking, $user, $level),
            'isKeyGiven' => $booking->isKeyGiven(),
            'isMailReceived' => $booking->isMailReceived(),
            'confirmBefore' => null !== $booking->confirmBefore() ? $this->time->day($booking->confirmBefore()) : null,
            'participants' => $booking->maxParticipants() > 0 ? $this->participants($booking, $user, $level) : null,
            'attachments' => $this->rules->canSeeAttachments($access, $room)
                ? array_map(static fn (Attachment $attachment): array => ['id' => $attachment->id(), 'name' => $attachment->name()], $this->attachments->of($booking))
                : [],
            'lending' => $this->lending->canTrack($access, $booking) ? $this->lending->describe($booking, $access) : null,
            'moderation' => $this->moderation($booking, $access),
            'series' => $this->series($booking),
            'can' => $this->permissions($booking, $user, $access),
        ];
    }

    /** @return array{name: string, isUnknown: bool, contactUrl: ?string} */
    private function beneficiary(Booking $booking, AccessLevel $level): array
    {
        return '' !== $booking->beneficiaryLogin()
            ? $this->people->account($booking->beneficiaryLogin(), $level)
            : $this->people->external($booking->externalBeneficiaryName(), $booking->externalBeneficiaryEmail(), $level);
    }

    /** @return list<array{name: string, value: string}> */
    private function customFields(Booking $booking, ?User $user, AccessLevel $level): array
    {
        $seesAll = $level->atLeast(AccessLevel::AreaAdministrator) || $booking->isFor($user) || $booking->isCreatedBy($user);
        $values = [];
        foreach ($this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $booking->room()->area()->id()], ['name' => 'ASC']) as $field) {
            $value = $booking->customFieldValue($field->id());
            if ($seesAll || (!$field->isConfidential() && '' !== $value)) {
                $values[] = ['name' => $field->name(), 'value' => str_replace('|', ' - ', $value)];
            }
        }

        return $values;
    }

    /** @return array{max: int, people: list<array<string, mixed>>, includesViewer: bool} */
    private function participants(Booking $booking, ?User $user, AccessLevel $level): array
    {
        $logins = $this->participants->of($booking);

        return [
            'max' => $booking->maxParticipants(),
            'people' => array_map(fn (string $login): array => $this->people->account($login, $level), $logins),
            'includesViewer' => null !== $user && \in_array($user->getUserIdentifier(), array_map(strtoupper(...), $logins), true),
        ];
    }

    /** @return array{state: string, moderator: ?string, reason: ?string}|null */
    private function moderation(Booking $booking, UserAccess $access): ?array
    {
        $state = $booking->moderation();
        if (ModerationState::None === $state) {
            return null;
        }
        if (ModerationState::Pending === $state) {
            return ['state' => 'pending', 'moderator' => null, 'reason' => null];
        }
        if (!$access->highestLevel()->atLeast(AccessLevel::User)) {
            return null;
        }
        $decision = $this->decisions->of($booking);

        return [
            'state' => lcfirst($state->name),
            'moderator' => $decision ? $this->people->account($decision['login'], AccessLevel::Anonymous)['name'] : null,
            'reason' => ($decision['reason'] ?? '') ?: null,
        ];
    }

    /** @return array<string, mixed>|null */
    private function series(Booking $booking): ?array
    {
        $series = null !== $booking->seriesId() ? $this->entityManager->find(BookingSeries::class, $booking->seriesId()) : null;
        if (null === $series) {
            return null;
        }
        $area = $booking->room()->area();

        return [
            'rule' => $series->rule()?->value,
            'weeksInterval' => $series->weeksInterval(),
            'weekdays' => RepetitionRule::Weekly === $series->rule() ? $series->weekdays() : [],
            'cycleDay' => RepetitionRule::CycleDay === $series->rule() && $this->settings->bool('jours_cycles_actif') ? $booking->cycleDay() : null,
            'start' => $this->time->start($series->start(), $area),
            'duration' => $this->time->duration($series->start(), $series->end(), $area),
            'lastDay' => $this->time->day($series->lastDay()),
            'skipsPublicHolidays' => $series->skipsPublicHolidays(),
            'skipsSchoolHolidays' => $series->skipsSchoolHolidays(),
        ];
    }

    /** @return array<string, bool> */
    private function permissions(Booking $booking, ?User $user, UserAccess $access): array
    {
        $canChange = $this->rules->canChange($user, $access, $booking);

        return [
            'change' => $canChange,
            'copy' => $this->rules->canBook($user, $access, $booking->room()),
            'swap' => $canChange && $this->settings->bool('fct_echange_resa') && $this->rules->isUpcoming($booking),
            'delete' => $this->rules->canDelete($user, $access, $booking),
            'participate' => $this->rules->canParticipate($user, $access, $booking),
            'registerOthers' => $this->rules->canRegisterOthers($user, $access, $booking),
            'attach' => $this->rules->canAttach($user, $access, $booking),
            'deleteAttachments' => $this->rules->canDeleteAttachments($user, $access, $booking),
            'moderate' => $booking->awaitsModeration() && $this->moderation->canModerate($access, $booking),
            'writeConfirmation' => $this->confirmation->canWrite($access, $booking),
            'seeHistory' => $this->rules->canSeeHistory($access, $booking),
        ];
    }
}
