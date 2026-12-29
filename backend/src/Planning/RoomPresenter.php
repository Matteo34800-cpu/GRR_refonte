<?php

declare(strict_types=1);

namespace App\Planning;

use App\Access\AccessLevel;
use App\Booking\BookingRepository;
use App\Resource\Room;
use App\Settings\Settings;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

/** Présente les ressources en tête des plannings. */
final readonly class RoomPresenter
{
    public function __construct(
        private BookingRepository $bookings,
        private Settings $settings,
        private HtmlSanitizerInterface $htmlSanitizer,
    ) {
    }

    /** @return array<int, array<string, mixed>> par identifiant de ressource */
    public function presentAll(PlanningSelection $selection): array
    {
        $borrowings = $this->bookings->currentBorrowings($selection->rooms);
        $rooms = [];
        foreach ($selection->rooms as $room) {
            $rooms[$room->id()] = $this->present($room, $selection, $borrowings[$room->id()] ?? null);
        }

        return $rooms;
    }

    /** @return array<string, mixed> */
    private function present(Room $room, PlanningSelection $selection, ?int $borrowedBooking): array
    {
        $level = $selection->access->levelOn($room);

        return [
            'id' => $room->id(),
            'name' => $room->name(),
            'description' => $room->description(),
            'capacity' => $room->capacity(),
            'isAvailable' => $room->isAvailable(),
            'isModerated' => $room->isModerated(),
            'commentHtml' => $this->htmlSanitizer->sanitize($room->planningCommentHtml()),
            'canOpenSheet' => $room->hasSheet() && $level->atLeast($this->settings->int('visu_fiche_description')),
            'canConfigure' => $level->atLeast($this->settings->int('acces_config') ?: AccessLevel::RoomManager->value),
            'borrowedBooking' => $room->tracksBorrowing() ? $borrowedBooking : null,
        ];
    }
}
