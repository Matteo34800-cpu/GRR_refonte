<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Booking\BookingContent;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Booking\Bulk\BulkBooking;
use App\Booking\Bulk\DailyHours;
use App\Calendar\BookingPeriod;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\PeriodNames;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\PersonPresenter;
use App\User\User;
use App\User\UserRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Réserver ou libérer en bloc, dans les domaines que cette personne administre. */
#[Route('/api/admin/bulk-booking')]
final readonly class BulkBookingController
{
    private const MAX_TITLE_LENGTH = 80;

    public function __construct(
        private AdminGuard $guard,
        private AreaRepository $areas,
        private RoomRepository $rooms,
        private BookingTypeRepository $types,
        private PeriodNames $periodNames,
        private BookingPeriod $period,
    ) {
    }

    #[Route(methods: ['GET'])]
    public function choices(#[CurrentUser] User $user, PersonPresenter $people): JsonResponse
    {
        $access = $this->guard->open(AdminPage::BulkBooking, $user);
        $areas = array_filter($this->areas->inDisplayOrder(), static fn (Area $area): bool => $access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator));

        return new JsonResponse([
            ...$this->period->toArray(),
            'people' => $people->choices([$user->getUserIdentifier()]),
            'defaultBeneficiary' => $user->getUserIdentifier(),
            'areas' => array_values(array_map(fn (Area $area): array => [
                'id' => $area->id(),
                'name' => $area->name(),
                'usesPeriods' => $area->usesPeriods(),
                'periods' => $this->periodNames->of($area),
                'openingTime' => \sprintf('%02d:00', $area->openingHour()),
                'types' => array_map(static fn (BookingType $type): array => ['letter' => $type->letter(), 'name' => $type->name()], $this->types->usedIn($area)),
                'rooms' => array_map(
                    static fn (Room $room): array => ['id' => $room->id(), 'name' => $room->name()],
                    array_values(array_filter($this->rooms->ofArea($area), $access->canSeeRoom(...))),
                ),
            ], $areas)),
        ]);
    }

    #[Route(methods: ['POST'])]
    public function run(Request $request, #[CurrentUser] User $user, BulkBooking $bulkBooking, UserRepository $users): JsonResponse
    {
        $access = $this->guard->open(AdminPage::BulkBooking, $user);
        $payload = Payload::of($request);
        $rooms = $this->chosenRooms($payload, $access);
        $areas = array_values(array_combine(array_map(static fn (Room $room): int => $room->area()->id(), $rooms), array_map(static fn (Room $room): Area => $room->area(), $rooms)));
        $content = $payload->bool('isDeletion') ? null : $this->content($payload, $areas, $users);
        $days = $this->period->keepOpen($payload->strings('days'));
        if ([] === $days) {
            throw new ApiProblem(422, 'admin_reservation_bloc_aucun_jour');
        }

        return new JsonResponse($bulkBooking->run($rooms, $days, DailyHours::read($payload, $areas, $this->periodNames->of($areas[0])), $content, $user));
    }

    /** @return non-empty-list<Room> */
    private function chosenRooms(Payload $payload, UserAccess $access): array
    {
        $rooms = array_values(array_filter(
            $this->rooms->findBy(['id' => $payload->ints('rooms')]),
            static fn (Room $room): bool => $access->levelOnArea($room->area())->atLeast(AccessLevel::AreaAdministrator) && $access->canSeeRoom($room),
        ));

        return [] === $rooms ? throw new ApiProblem(422, 'choose_a_room') : $rooms;
    }

    /** @param list<Area> $areas */
    private function content(Payload $payload, array $areas, UserRepository $users): BookingContent
    {
        $title = $payload->string('title');
        if ('' === $title) {
            throw new ApiProblem(422, "Vous n'avez pas saisi la description brève.");
        }
        if (mb_strlen($title) > self::MAX_TITLE_LENGTH) {
            throw new ApiProblem(422, 'admin_reservation_bloc_nom_trop_long');
        }
        $letter = $payload->string('type');
        foreach ($areas as $area) {
            if (!\in_array($letter, array_map(static fn (BookingType $type): string => $type->letter(), $this->types->usedIn($area)), true)) {
                throw new ApiProblem(422, 'choose_a_type');
            }
        }
        $beneficiary = $users->findOneBy(['login' => $payload->string('beneficiary')]) ?? throw new ApiProblem(422, 'invalid_parameters');

        return new BookingContent($title, $payload->string('description'), $letter, $beneficiary->getUserIdentifier());
    }
}
