<?php

declare(strict_types=1);

namespace App\Planning;

use App\Access\AccessLevel;
use App\Booking\Booking;
use App\Booking\BookingRules;
use App\Booking\CustomField;
use App\Settings\Settings;

/**
 * Choisit ce qu'une personne voit d'une réservation dans les plannings.
 * Une information masquée n'est jamais envoyée au navigateur.
 */
final readonly class BookingPresenter
{
    public function __construct(private Settings $settings, private BookingRules $rules)
    {
    }

    /**
     * @param array<string, mixed>|null $hours heures affichées, null pour des créneaux intitulés
     *
     * @return array<string, mixed>
     */
    public function present(Booking $booking, BookingsContext $context, PlanningSelection $selection, ?array $hours): array
    {
        $level = $selection->access->levelOn($booking->room());
        $isManager = $level->atLeast(AccessLevel::RoomManager);
        $hidesDetails = !$this->rules->canSeeDetails($selection->user, $selection->access, $booking);
        $content = fn (BookingPlacement $placement): array => $this->content($booking, $context, $level, $placement, $hours, $hidesDetails);

        return [
            'id' => $booking->id(),
            'color' => PlanningColors::keyOf($booking),
            'isFull' => $booking->maxParticipants() > 0 && $context->participantCount($booking) >= $booking->maxParticipants(),
            'cell' => $content(BookingPlacement::Cell),
            'tooltip' => $booking->room()->isAvailable() || $isManager ? $content(BookingPlacement::Tooltip) : null,
            'canOpen' => $this->rules->canOpen($selection->user, $selection->access, $booking),
            'isBorrowed' => $booking->isBorrowed(),
            'confirmBefore' => $booking->confirmBefore(),
            'awaitsModeration' => $booking->awaitsModeration(),
            'isKeyGiven' => $booking->isKeyGiven(),
            'isMailReceived' => $this->settings->bool('show_courrier') ? $booking->isMailReceived() : null,
            'isParticipant' => $context->isParticipant($booking),
            'hasAttachment' => $context->hasAttachment($booking),
        ];
    }

    /**
     * @param array<string, mixed>|null $hours
     *
     * @return array<string, mixed>
     */
    private function content(Booking $booking, BookingsContext $context, AccessLevel $level, BookingPlacement $placement, ?array $hours, bool $hidesDetails): array
    {
        $shows = fn (BookingField $field): bool => $this->placement($field, $level) === $placement;
        $detail = static fn (string $value): ?string => $hidesDetails || '' === $value ? null : $value;
        $showsTitle = $shows(BookingField::Title) && '' !== $booking->title();

        return [
            'hours' => $shows(BookingField::Hours) ? $hours : null,
            'beneficiary' => $shows(BookingField::Beneficiary) ? $detail($context->beneficiaryName($booking)) : null,
            'creator' => $shows(BookingField::Creator) ? $detail($context->userName($booking->creatorLogin())) : null,
            'type' => $shows(BookingField::Type) ? $context->type($booking)?->name() : null,
            'title' => $showsTitle ? $detail($booking->title()) : null,
            'showsNumber' => !$showsTitle,
            'description' => $shows(BookingField::Description) ? $detail($booking->description()) : null,
            'participants' => BookingPlacement::Cell === $placement && $shows(BookingField::Participants) && $booking->maxParticipants() > 0
                ? ['count' => $context->participantCount($booking), 'max' => $booking->maxParticipants()]
                : null,
            'customFields' => $hidesDetails ? [] : $this->customFields($booking, $context, $level, $placement),
        ];
    }

    /** Dans la case d'un planning et sur la fiche, le titre peut être remplacé par le numéro de la réservation. */
    public function showsTitle(AccessLevel $level): bool
    {
        return $level->atLeast(AccessLevel::AreaAdministrator) || BookingPlacement::Cell === $this->placement(BookingField::Title, $level);
    }

    public function showsCreator(AccessLevel $level): bool
    {
        return null !== $this->placement(BookingField::Creator, $level);
    }

    /** @return list<array{name: string, value: string}> */
    private function customFields(Booking $booking, BookingsContext $context, AccessLevel $level, BookingPlacement $placement): array
    {
        $isAdministrator = $level->atLeast(AccessLevel::AreaAdministrator);
        $isVisible = static fn (CustomField $field): bool => (!$field->isConfidential() || $isAdministrator)
            && ($field->isShownInPlanning() || ($isAdministrator && BookingPlacement::Tooltip === $placement));
        $values = [];
        foreach (array_filter($context->customFields, $isVisible) as $field) {
            $value = $booking->customFieldValue($field->id());
            if ('' !== $value) {
                $values[] = ['name' => $field->name(), 'value' => str_replace('|', ',', $value)];
            }
        }

        return $values;
    }

    private function placement(BookingField $field, AccessLevel $level): ?BookingPlacement
    {
        $suffix = match ($level) {
            AccessLevel::Anonymous => 'nc',
            AccessLevel::Visitor => 'vi',
            AccessLevel::User => 'us',
            AccessLevel::RoomManager => 'gr',
            default => 'ad',
        };

        return BookingPlacement::tryFrom($this->settings->int('display_'.$field->value.'_'.$suffix));
    }
}
