<?php

declare(strict_types=1);

namespace App\BookingRequest\Api;

use App\Access\UserAccessLoader;
use App\Booking\BookingTime;
use App\Booking\Moderation;
use App\BookingRequest\BookingRequest;
use App\BookingRequest\BookingRequests;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Traitement des demandes par les gestionnaires. */
#[Route('/api/booking-requests')]
final readonly class BookingRequestController
{
    public function __construct(private BookingRequests $requests, private UserAccessLoader $accessLoader)
    {
    }

    #[Route(methods: ['GET'])]
    public function pending(#[CurrentUser] ?User $user, Moderation $moderation, BookingTime $time): JsonResponse
    {
        $access = $this->accessLoader->load($user);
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
    public function decide(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (null === $user) {
            throw new ApiProblem(403, 'norights');
        }
        $payload = Payload::of($request);
        $access = $this->accessLoader->load($user);
        if ($payload->optionalBool('isAccepted') ?? throw new ApiProblem(400, 'invalid_parameters')) {
            $this->requests->accept($id, $user, $access);
        } else {
            $this->requests->refuse($id, $user, $access, trim($payload->string('reason')));
        }

        return new JsonResponse(null, 204);
    }
}
