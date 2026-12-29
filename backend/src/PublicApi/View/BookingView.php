<?php

declare(strict_types=1);

namespace App\PublicApi\View;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingRules;
use App\Booking\BookingTime;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Booking\ModerationState;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;

/** Décrit une réservation aux autres applications. */
final readonly class BookingView
{
    public function __construct(
        private BookingRules $rules,
        private BookingTypeRepository $types,
        private BookingTime $time,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param list<Booking> $bookings
     *
     * @return list<array<string, mixed>>
     */
    public function summaries(array $bookings, User $user, UserAccess $access): array
    {
        $types = $this->types->byLetter();

        return array_map(fn (Booking $booking): array => $this->summary($booking, $types, $user, $access), $bookings);
    }

    /** @return array<string, mixed> le résumé, les champs additionnels et le droit de supprimer */
    public function full(Booking $booking, User $user, UserAccess $access): array
    {
        [$summary] = $this->summaries([$booking], $user, $access);

        return [
            ...$summary,
            ...$this->isHidden($booking, $user, $access) ? [] : ['extra_fields' => $this->customFields($booking, $user, $access)],
            'can_delete' => $this->rules->canDelete($user, $access, $booking),
        ];
    }

    public function moment(int $time): string
    {
        return $this->time->local($time)->format(\DATE_ATOM);
    }

    /**
     * @param array<string, BookingType> $types
     *
     * @return array<string, mixed>
     */
    private function summary(Booking $booking, array $types, User $user, UserAccess $access): array
    {
        $isHidden = $this->isHidden($booking, $user, $access);
        $type = $types[$booking->typeLetter()] ?? null;
        $color = $type?->color()->jsonSerialize();
        $external = trim($booking->externalBeneficiaryName().'|'.$booking->externalBeneficiaryEmail(), '|');
        $details = [
            'name' => $booking->title(),
            'description' => $booking->description(),
            'type' => ['letter' => $booking->typeLetter(), 'name' => $type?->name(), 'color' => $color['background'] ?? null, 'text_color' => $color['text'] ?? null],
            'beneficiary' => $booking->beneficiaryLogin() ?: null,
            'beneficiary_ext' => $external ?: null,
            'created_by' => $booking->creatorLogin(),
        ];

        return [
            'id' => $booking->id(),
            'room_id' => $booking->room()->id(),
            'area_id' => $booking->room()->area()->id(),
            'start' => $this->moment($booking->start()),
            'end' => $this->moment($booking->end()),
            ...$isHidden ? array_map(static fn (): null => null, $details) : $details,
            'confidential' => $isHidden,
            'mine' => self::isMine($booking, $user),
            'moderation' => match ($booking->moderation()) {
                ModerationState::None => 'none',
                ModerationState::Pending => 'pending',
                ModerationState::Accepted => 'accepted',
                ModerationState::Refused => 'refused',
            },
            'borrowed' => $booking->isBorrowed(),
            'series_id' => $booking->seriesId(),
            'max_participants' => $booking->maxParticipants(),
            'updated_at' => $this->moment($booking->updatedAt()->getTimestamp()),
        ];
    }

    /** @return list<array{id: int, name: string, value: string}> */
    private function customFields(Booking $booking, User $user, UserAccess $access): array
    {
        $seesConfidential = self::isMine($booking, $user) || $this->rules->canSeeHistory($access, $booking);
        $fields = $this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $booking->room()->area()->id()]);

        return array_map(
            static fn (CustomField $field): array => ['id' => $field->id(), 'name' => $field->name(), 'value' => $booking->customFieldValue($field->id())],
            array_values(array_filter($fields, static fn (CustomField $field): bool => $seesConfidential || !$field->isConfidential())),
        );
    }

    private function isHidden(Booking $booking, User $user, UserAccess $access): bool
    {
        return !self::isMine($booking, $user) && !$this->rules->canSeeDetails($user, $access, $booking);
    }

    private static function isMine(Booking $booking, User $user): bool
    {
        return $booking->isFor($user) || $booking->isCreatedBy($user);
    }
}
