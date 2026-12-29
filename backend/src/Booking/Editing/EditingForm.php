<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingRules;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Booking\RepetitionCalendar;
use App\Planning\BookingPresenter;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\PeriodNames;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\User\PersonPresenter;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Tout ce qu'il faut pour afficher le formulaire de réservation : les choix offerts à cette personne et les valeurs de départ.
 * Les choix de tous les domaines sont donnés en une fois, pour changer de domaine sans attendre.
 */
final readonly class EditingForm
{
    public function __construct(
        private AreaRepository $areas,
        private RoomRepository $rooms,
        private BookingTypeRepository $types,
        private UserRepository $users,
        private PeriodNames $periodNames,
        private PersonPresenter $people,
        private BookingPresenter $planningPresenter,
        private BookingRules $rules,
        private RepetitionCalendar $repetitions,
        private EntityManagerInterface $entityManager,
        private Settings $settings,
    ) {
    }

    /**
     * @param Room                 $room   ressource choisie au départ
     * @param array<string, mixed> $values valeurs de départ, voir FormValues
     *
     * @return array<string, mixed>
     */
    public function build(FormMode $mode, Room $room, array $values, ?Booking $booking, User $user, UserAccess $access): array
    {
        $areas = $this->offeredAreas($room, $mode, $access);
        $canChooseBeneficiary = \in_array(true, array_column(array_merge(...array_column($areas, 'rooms')), 'canChooseBeneficiary'), true);
        $day = fn (string $setting): string => (new \DateTimeImmutable('@'.$this->settings->int($setting)))->setTimezone($this->settings->timezone())->format('Y-m-d');

        return [
            'mode' => $mode->value,
            'id' => FormMode::Copy !== $mode ? $booking?->id() : null,
            'creator' => FormMode::Copy !== $mode && null !== $booking ? $this->creator($booking, $access) : null,
            'firstDay' => $day('begin_bookings'),
            'lastDay' => $day('end_bookings'),
            'roomListSize' => $this->settings->int('longueur_liste_ressources_max', 20),
            'isCentered' => $this->settings->bool('form_layout_centered'),
            'asksMail' => $this->settings->bool('show_courrier'),
            'asksExternalEmail' => $this->settings->bool('automatic_mail'),
            'cycleDayCount' => $this->settings->bool('jours_cycles_actif') ? $this->settings->int('nombre_jours_Jours_Cycles') : 0,
            'canSkipPublicHolidays' => $this->repetitions->offersPublicHolidays(),
            'canSkipSchoolHolidays' => $this->repetitions->offersSchoolHolidays(),
            // Modifiée seule, une réservation garde sa série
            'isInSeries' => FormMode::Change === $mode && null !== $booking?->seriesId(),
            'areas' => $areas,
            'people' => $canChooseBeneficiary ? $this->people($user, $booking) : [],
            'values' => $values,
        ];
    }

    /** @return list<array<string, mixed>> une réservation ne passe pas d'un domaine à heures à un domaine à créneaux intitulés */
    private function offeredAreas(Room $selected, FormMode $mode, UserAccess $access): array
    {
        $offered = [];
        foreach ($this->areas->inDisplayOrder() as $area) {
            if ($area !== $selected->area() && ($area->usesPeriods() || $selected->area()->usesPeriods())) {
                continue;
            }
            $rooms = array_values(array_filter(
                $this->rooms->ofArea($area),
                fn (Room $room): bool => $room === $selected || $access->canSeeRoom($room) && $this->rules->isOpenTo($access, $room),
            ));
            if ([] !== $rooms) {
                $offered[] = $this->area($area, $rooms, $mode, $access);
            }
        }

        return $offered;
    }

    /**
     * @param list<Room> $rooms
     *
     * @return array<string, mixed>
     */
    private function area(Area $area, array $rooms, FormMode $mode, UserAccess $access): array
    {
        $types = $this->types->offeredTo($access, $area);
        $default = array_values(array_filter($types, static fn (BookingType $type): bool => $type->id() === $area->defaultBookingType()));

        return [
            'id' => $area->id(),
            'name' => $area->name(),
            'weekStart' => $area->weekStart(),
            'periods' => $area->usesPeriods() ? $this->periodNames->of($area) : null,
            'opening' => \sprintf('%02d:00', $area->openingHour()),
            'closing' => \sprintf('%02d:%02d', $area->closingHour() + intdiv($area->closingMinutes(), 60), $area->closingMinutes() % 60),
            'title' => $area->titlePolicy()->key(),
            'description' => $area->descriptionPolicy()->key(),
            'durationUnits' => array_column(DurationUnit::offeredIn($area), 'value'),
            'types' => array_map(static fn (BookingType $type): array => ['letter' => $type->letter(), 'name' => $type->name()], $types),
            'defaultType' => ($default[0] ?? null)?->letter(),
            'customFields' => array_map(static fn (CustomField $field): array => [
                'id' => $field->id(),
                'name' => $field->name(),
                'type' => $field->type()->key(),
                'isRequired' => $field->isRequired(),
                'choices' => $field->choices(),
                'default' => implode('|', $field->defaultChoices()),
            ], $this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $area->id()], ['name' => 'ASC'])),
            'rooms' => array_map(fn (Room $room): array => $this->room($room, $mode, $access), $rooms),
        ];
    }

    /** @return array{id: int, name: string, description: string, isModerated: bool, asksDuration: bool, canChooseBeneficiary: bool, canNotify: bool, maxSeriesDays: ?int, confirmationDays: int, asksKey: bool, asksBorrowing: bool, defaultMaxParticipants: ?int} */
    private function room(Room $room, FormMode $mode, UserAccess $access): array
    {
        $level = $access->levelOn($room);
        $isManager = $level->atLeast(AccessLevel::RoomManager);

        return [
            'id' => $room->id(),
            'name' => $room->name(),
            'description' => $room->description(),
            'isModerated' => $room->isModerated(),
            'asksDuration' => $room->asksDuration(),
            // Un simple utilisateur choisit le bénéficiaire à la création, mais ne le change plus ensuite
            'canChooseBeneficiary' => $this->rules->canBookForOthers($access, $room) && ($isManager || \in_array($mode, [FormMode::Create, FormMode::Copy], true)),
            'canNotify' => $isManager && $this->settings->mailEnabled(),
            'maxSeriesDays' => $this->rules->maxSeriesDays($access, $room),
            'confirmationDays' => $room->confirmationDays(),
            'asksKey' => $room->tracksKeys(),
            'asksBorrowing' => $isManager && $room->tracksBorrowing(),
            'defaultMaxParticipants' => $room->acceptsParticipants() && $level->atLeast($room->participantLevel()) ? $room->defaultMaxParticipants() : null,
        ];
    }

    /** Le créateur est montré selon le même réglage que dans les plannings. */
    private function creator(Booking $booking, UserAccess $access): ?string
    {
        $level = $access->levelOn($booking->room());

        return $this->planningPresenter->showsCreator($level) ? $this->people->account($booking->creatorLogin(), AccessLevel::Anonymous)['name'] : null;
    }

    /** @return list<array{login: string, name: string}> avec le bénéficiaire actuel, même si son compte n'est plus actif */
    private function people(User $user, ?Booking $booking): array
    {
        $users = $this->users->active();
        $current = $booking?->beneficiaryLogin() ?? '';
        $others = '' !== $current ? [$user, $this->users->findOneBy(['login' => $current])] : [$user];
        foreach ($others as $other) {
            if (null !== $other && !\in_array($other, $users, true)) {
                array_unshift($users, $other);
            }
        }

        return array_map(static fn (User $person): array => [
            'login' => $person->getUserIdentifier(),
            'name' => $person->lastName().' '.$person->firstName(),
        ], $users);
    }
}
