<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Access\LevelVoter;
use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Booking\BookingTime;
use App\Booking\BookingVoter;
use App\Booking\Moderation;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/moderation')]
#[IsGranted(LevelVoter::MANAGER)]
final readonly class ModerationController
{
    public function __construct(private Moderation $moderation)
    {
    }

    #[Route(methods: ['GET'])]
    public function pending(UserAccess $access, BookingTime $time, Settings $settings): JsonResponse
    {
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

    #[Route(methods: ['POST'])]
    public function decide(#[MapRequestPayload] ModerationDecision $decision, #[CurrentUser] User $user, BookingRepository $repository, AuthorizationCheckerInterface $authorization): JsonResponse
    {
        $bookings = $repository->findBy(['id' => $decision->bookingIds]);
        foreach ($bookings as $booking) {
            if (!$authorization->isGranted(BookingVoter::MODERATE, $booking)) {
                throw new AccessDeniedException();
            }
        }
        if ([] === $bookings) {
            throw new ApiProblem(404, 'invalid_entry_id');
        }
        if ($decision->wholeSeries) {
            $bookings = array_merge(...array_map($this->moderation->pendingInSeriesOf(...), $bookings));
        }

        return new JsonResponse(['moderated' => $this->moderation->decide($bookings, $decision->isAccepted, $user, $decision->reason)]);
    }
}
