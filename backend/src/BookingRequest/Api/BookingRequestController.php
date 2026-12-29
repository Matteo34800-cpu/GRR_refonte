<?php

declare(strict_types=1);

namespace App\BookingRequest\Api;

use App\Access\UserAccess;
use App\Booking\BookingTime;
use App\Booking\Moderation;
use App\BookingRequest\BookingRequest;
use App\BookingRequest\BookingRequests;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Traitement des demandes par les gestionnaires. */
#[Route('/api/booking-requests')]
final readonly class BookingRequestController
{
    public function __construct(private BookingRequests $requests)
    {
    }

    #[Route(methods: ['GET'])]
    public function pending(UserAccess $access, Moderation $moderation, BookingTime $time): JsonResponse
    {
        if (!$moderation->isOpenTo($access)) {
            throw new ApiProblem(403, 'norights');
        }

        return new JsonResponse(['requests' => array_map(function (BookingRequest $request) use ($time): array {
            $area = $request->room()->area();
            $requester = $request->requester();

            return [
                'id' => $request->id(),
                'requester' => ['name' => $requester->fullName(), 'email' => $requester->email, 'phone' => $requester->phone],
                'subject' => $request->subject(),
                'area' => $area->name(),
                'room' => $request->room()->name(),
                'start' => $time->clock($request->start(), $area),
                'end' => $time->clock($request->end(), $area),
                'received' => $time->clock($request->receivedAt(), $area),
                'isPlaceTaken' => $this->requests->isPlaceTaken($request),
            ];
        }, $this->requests->pending($access))]);
    }

    #[Route('/{id<\d+>}', methods: ['POST'])]
    public function decide(int $id, #[MapRequestPayload] RequestDecision $decision, #[CurrentUser] ?User $user, UserAccess $access): JsonResponse
    {
        if (null === $user) {
            throw new ApiProblem(403, 'norights');
        }
        if ($decision->isAccepted) {
            $this->requests->accept($id, $user, $access);
        } else {
            $this->requests->refuse($id, $user, $access, $decision->reason);
        }

        return new JsonResponse(null, 204);
    }
}
