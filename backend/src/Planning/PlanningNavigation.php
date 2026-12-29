<?php

declare(strict_types=1);

namespace App\Planning;

use App\Access\AccessLevel;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Resource\Site;
use App\Settings\Settings;

/** Menu commun à tous les plannings : sites, domaines, ressources, calendrier et légendes. */
final readonly class PlanningNavigation
{
    private const LEGEND_SHOWN = 0;

    public function __construct(
        private AreaRepository $areas,
        private RoomRepository $rooms,
        private BookingTypeRepository $types,
        private PlanningColors $colors,
        private Settings $settings,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(PlanningSelection $selection): array
    {
        $access = $selection->access;
        $area = $selection->area;
        $visibleAreas = array_filter($this->areas->inDisplayOrder(), $access->canSeeArea(...));
        $rooms = $this->rooms->ofArea($area);
        $multisite = $this->settings->bool('module_multisite');

        $canMove = $this->settings->bool('fct_drag_drop') && $access->highestLevel()->atLeast(AccessLevel::User);

        return [
            'canMoveBookings' => $canMove,
            'canSwapBookings' => $canMove && $this->settings->bool('fct_echange_resa'),
            'listFormat' => $selection->user?->listType() ?: $this->settings->string('area_list_format', 'item'),
            'menuPosition' => 2 === $this->settings->int('menu_gauche', 1) ? 'top' : 'left',
            'menuStartsHidden' => 0 === $this->settings->int('menu_gauche', 1),
            'showsDateField' => $this->settings->bool('select_date_directe'),
            'calendarCount' => max(0, $this->settings->int('nb_calendar', 1)),
            'printOpensNewWindow' => $this->settings->bool('pview_new_windows'),
            'weekStart' => $area->weekStart(),
            'displayedDays' => $area->displayedDays() ?: range(0, 6),
            'site' => $multisite ? $selection->site()?->id() : null,
            'sites' => $multisite ? $this->sites($visibleAreas, $selection) : [],
            'area' => $area->id(),
            'areas' => array_map(self::option(...), array_values(array_filter(
                $visibleAreas,
                static fn (Area $other): bool => !$multisite || $other->site() === $selection->site(),
            ))),
            'rooms' => array_map(
                static fn (Room $room): array => [...self::option($room), 'description' => $room->description()],
                array_values(array_filter($rooms, $access->canSeeRoom(...))),
            ),
            'colors' => (object) $this->colors->all(),
            'typeLegend' => self::LEGEND_SHOWN === $this->settings->int('legend', 1)
                ? array_map(static fn (BookingType $type): array => ['name' => $type->name(), 'color' => $type->letter()], $this->types->usedIn($area))
                : null,
            'iconLegend' => self::LEGEND_SHOWN === $this->settings->int('legend_icones', 1) ? $this->iconLegend($rooms) : null,
        ];
    }

    /**
     * Sites où cette personne voit au moins un domaine. Il n'y a rien à choisir s'il n'y en a qu'un.
     *
     * @param array<Area> $visibleAreas
     *
     * @return list<array{id: int, name: string}>
     */
    private function sites(array $visibleAreas, PlanningSelection $selection): array
    {
        $sites = [];
        foreach ($visibleAreas as $area) {
            $site = $area->site();
            if ($site && $selection->access->canSeeSite($site)) {
                $sites[$site->id()] = self::option($site);
            }
        }
        ksort($sites);

        return \count($sites) > 1 ? array_values($sites) : [];
    }

    /** @return array{id: int, name: string} */
    private static function option(Site|Area|Room $item): array
    {
        return ['id' => $item->id(), 'name' => $item->name()];
    }

    /**
     * Seulement les icônes des fonctions utilisées dans le domaine.
     *
     * @param list<Room> $rooms
     *
     * @return list<string>
     */
    private function iconLegend(array $rooms): array
    {
        $uses = static fn (callable $feature): bool => [] !== array_filter($rooms, $feature);

        return array_keys(array_filter([
            'borrowed' => $uses(static fn (Room $room): bool => $room->tracksBorrowing()),
            'toConfirm' => $uses(static fn (Room $room): bool => $room->confirmationDays() > 0),
            'moderation' => $uses(static fn (Room $room): bool => $room->isModerated()),
            'key' => $uses(static fn (Room $room): bool => $room->tracksKeys()),
            'mailReceived' => $this->settings->bool('show_courrier'),
            'mailExpected' => $this->settings->bool('show_courrier'),
            'participant' => $uses(static fn (Room $room): bool => $room->acceptsParticipants()),
            'attachment' => true,
            'closed' => true,
        ]));
    }
}
