<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Access\UserAccessLoader;
use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Booking\BookingTime;
use App\Booking\Moderation;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/moderation')]
final readonly class ModerationController
{
    public function __construct(private Moderation $moderation, private UserAccessLoader $accessLoader)
    {
    }

    #[Route(methods: ['GET'])]
    public function pending(#[CurrentUser] ?User $user, BookingTime $time, Settings $settings): JsonResponse
    {
        $access = $this->accessLoader->load($user);
        if (!$this->moderation->isOpenTo($access)) {
            throw new ApiProblem(403, 'norights');
        }
        $showsSites = $settings->bool('module_multisite');

        return new JsonResponse([
            'showsSites' => $showsSites,
            'bookings' => array_map(static fn (Booking $booking): array => [
                'id' => $booking->id(),
                'place' => $showsSites ? $booking->room()->area()->site()?->name() ?? '' : $booking->room()->area()->name(),
                'room' => $booking->room()->name(),
                'usesPeriods' => $booking->room()->area()->usesPeriods(),
                'start' => $time->start($booking->start(), $booking->room()->area()),
                'creator' => $booking->creatorLogin(),
                'beneficiary' => $booking->beneficiaryLogin() ?: $booking->externalBeneficiaryName(),
            ], $this->moderation->pending($access)),
        ]);
    }

    /** « wholeSeries » étend la décision aux réservations des mêmes séries qui sont encore en attente. */
    #[Route(methods: ['POST'])]
    public function decide(Request $request, #[CurrentUser] ?User $user, BookingRepository $repository): JsonResponse
    {
        $payload = Payload::of($request);
        $isAccepted = $payload->optionalBool('isAccepted') ?? throw new ApiProblem(400, 'invalid_parameters');
        $access = $this->accessLoader->load($user);
        $bookings = $repository->findBy(['id' => $payload->ints('bookingIds')]);
        foreach ($bookings as $booking) {
            if (null === $user || !$this->moderation->canModerate($access, $booking)) {
                throw new ApiProblem(403, 'norights');
            }
        }
        if (null === $user || [] === $bookings) {
            throw new ApiProblem(404, 'invalid_entry_id');
        }
        if ($payload->bool('wholeSeries')) {
            $bookings = array_merge(...array_map($this->moderation->pendingInSeriesOf(...), $bookings));
        }

        return new JsonResponse(['moderated' => $this->moderation->decide($bookings, $isAccepted, $user, $payload->string('reason'))]);
    }
}
