<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\BookingOpener;
use App\Booking\Borrowing;
use App\Booking\Lending;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class LendingController
{
    /** « state » (returned, borrowed ou borrowedWithReminder), « isKeyGiven » et « isMailReceived » : ce qui manque n'est pas changé. */
    #[Route('/api/bookings/{id}/lending', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function __invoke(int $id, Request $request, #[CurrentUser] ?User $user, BookingOpener $opener, Lending $lending): JsonResponse
    {
        [$booking, $access] = $opener->open($id, $user);
        if (!$lending->canTrack($access, $booking)) {
            throw new ApiProblem(403, 'norights');
        }
        $payload = Payload::of($request);
        $state = $payload->optionalString('state');
        $borrowing = null === $state ? null : Borrowing::fromKey($state) ?? throw new ApiProblem(400, 'invalid_parameters');
        if (Borrowing::BorrowedWithReminder === $borrowing && !$lending->canRemind($booking)) {
            throw new ApiProblem(422, 'necessite_fonction_mail_automatique');
        }
        $lending->track($booking, $borrowing, $payload->optionalBool('isKeyGiven'), $payload->optionalBool('isMailReceived'));

        return new JsonResponse(null, 204);
    }
}
