<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Administration\AdminPage;
use App\Booking\BookingContent;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Booking\Bulk\BulkBooking;
use App\Booking\Bulk\BulkRequest;
use App\Booking\Bulk\DailyHours;
use App\Calendar\BookingPeriod;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\PeriodNames;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Shared\Api\ApiProblem;
use App\User\PersonPresenter;
use App\User\User;
use App\User\UserRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Réserver ou libérer en bloc, dans les domaines que cette personne administre. */
#[Route('/api/admin/bulk-booking')]
#[IsGranted(AdminPage::BulkBooking->value)]
final readonly class BulkBookingController
{
    public function __construct(
        private AreaRepository $areas,
        private RoomRepository $rooms,
        private BookingTypeRepository $types,
        private PeriodNames $periodNames,
        private BookingPeriod $period,
    ) {
    }

    #[Route(methods: ['GET'])]
    public function choices(#[CurrentUser] User $user, PersonPresenter $people, UserAccess $access): JsonResponse
    {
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
    public function run(#[MapRequestPayload] BulkRequest $request, #[CurrentUser] User $user, BulkBooking $bulkBooking, UserRepository $users, UserAccess $access): JsonResponse
    {
        $rooms = $this->chosenRooms($request, $access);
        $areas = array_values(array_combine(array_map(static fn (Room $room): int => $room->area()->id(), $rooms), array_map(static fn (Room $room): Area => $room->area(), $rooms)));
        $content = $request->isDeletion ? null : $this->content($request, $areas, $users);
        $days = $this->period->keepOpen($request->days);
        if ([] === $days) {
            throw new ApiProblem(422, 'admin_reservation_bloc_aucun_jour');
        }

        return new JsonResponse($bulkBooking->run($rooms, $days, DailyHours::read($request, $areas, $this->periodNames->of($areas[0])), $content, $user));
    }

    /** @return non-empty-list<Room> */
    private function chosenRooms(BulkRequest $request, UserAccess $access): array
    {
        $rooms = array_values(array_filter(
            $this->rooms->findBy(['id' => $request->rooms]),
            static fn (Room $room): bool => $access->levelOnArea($room->area())->atLeast(AccessLevel::AreaAdministrator) && $access->canSeeRoom($room),
        ));

        return [] === $rooms ? throw new ApiProblem(422, 'choose_a_room') : $rooms;
    }

    /** @param list<Area> $areas */
    private function content(BulkRequest $request, array $areas, UserRepository $users): BookingContent
    {
        foreach ($areas as $area) {
            if (!\in_array($request->type, array_map(static fn (BookingType $type): string => $type->letter(), $this->types->usedIn($area)), true)) {
                throw new ApiProblem(422, 'choose_a_type');
            }
        }
        $beneficiary = $users->findOneBy(['login' => $request->beneficiary]) ?? throw new ApiProblem(422, 'invalid_parameters');

        return new BookingContent($request->title, $request->description, $request->type, $beneficiary->getUserIdentifier());
    }
}
