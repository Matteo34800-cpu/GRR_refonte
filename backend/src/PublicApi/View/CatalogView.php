<?php

declare(strict_types=1);

namespace App\PublicApi\View;

use App\Access\UserAccess;
use App\Booking\BookingRules;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Resource\Area;
use App\Resource\PeriodNames;
use App\Resource\Room;
use App\Resource\Site;
use App\Settings\Settings;

/** Décrit aux autres applications ce qui se réserve, et comment. */
final readonly class CatalogView
{
    private const DAY = 86400;

    public function __construct(private Settings $settings, private PeriodNames $periods, private BookingRules $rules, private BookingTypeRepository $types)
    {
    }

    /** @return array<string, mixed> */
    public function site(Site $site): array
    {
        $details = $site->details();

        return [
            'id' => $site->id(),
            'code' => $details->code,
            'name' => $details->name,
            'address' => array_values(array_filter([$details->address1, $details->address2, $details->address3])),
            'postal_code' => $details->postalCode,
            'city' => $details->city,
            'country' => $details->country,
            'phone' => $details->phone,
        ];
    }

    /** @return array<string, mixed> */
    public function area(Area $area, UserAccess $access): array
    {
        $usesPeriods = $area->usesPeriods();

        return [
            'id' => $area->id(),
            'name' => $area->name(),
            'site_id' => $this->settings->bool('module_multisite') ? $area->site()?->id() : null,
            'restricted' => $area->isRestricted(),
            'order' => $area->position(),
            'mode' => $usesPeriods ? 'periods' : 'time',
            'periods' => $this->periods->of($area),
            'day_start' => \sprintf('%02d:00', $area->openingHour()),
            'day_end' => $usesPeriods ? null : \sprintf('%02d:%02d', $area->closingHour(), $area->closingMinutes()),
            'resolution' => $area->slotSeconds(),
            'week_starts' => $area->weekStart(),
            'open_days' => $area->displayedDays(),
            'default_duration' => $area->defaultDuration(),
            'max_duration' => $area->maxDuration() > 0 ? $area->maxDuration() * ($usesPeriods ? self::DAY : 60) : null,
            'max_booking' => self::limit($area->maxBookingsPerUser()),
            'user_level' => $access->levelOnArea($area)->value,
        ];
    }

    /** @return array<string, mixed> */
    public function room(Room $room, UserAccess $access): array
    {
        return [
            'id' => $room->id(),
            'area_id' => $room->area()->id(),
            'name' => $room->name(),
            'description' => $room->description(),
            'capacity' => $room->capacity(),
            'order' => $room->position(),
            'available' => $room->isAvailable(),
            'moderated' => $room->isModerated(),
            // Du HTML, saisi par l'administrateur avec un éditeur
            'comment' => $room->planningCommentHtml() ?: null,
            'max_booking' => self::limit($room->maxBookingsPerUser()),
            'max_advance_days' => self::limit($room->maxDaysAhead()),
            'min_advance_minutes' => $room->minMinutesAhead(),
            'allow_past' => $room->allowsPast(),
            'participants' => $room->acceptsParticipants(),
            'user_level' => $access->levelOn($room)->value,
            'can_book' => $this->rules->isOpenTo($access, $room),
            'can_book_for_others' => $this->rules->canBookForOthers($access, $room),
        ];
    }

    /** @return list<array<string, mixed>> types que cette personne peut donner à une réservation du domaine */
    public function types(Area $area, UserAccess $access): array
    {
        return array_map(static function (BookingType $type) use ($area): array {
            $color = $type->color()->jsonSerialize();

            return [
                'letter' => $type->letter(),
                'name' => $type->name(),
                'color' => $color['background'],
                'text_color' => $color['text'],
                'default' => $type->id() === $area->defaultBookingType(),
            ];
        }, $this->types->offeredTo($access, $area));
    }

    /** @return array<string, mixed> */
    public function field(CustomField $field): array
    {
        return [
            'id' => $field->id(),
            'name' => $field->name(),
            'type' => $field->type()->value,
            'required' => $field->isRequired(),
            'confidential' => $field->isConfidential(),
            'choices' => $field->choices(),
        ];
    }

    private static function limit(int $value): ?int
    {
        return $value < 0 ? null : $value;
    }
}
