<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\Booking;
use App\Booking\BookingVoter;
use App\Booking\Participants;
use App\Shared\Api\ApiProblem;
use App\User\PersonPresenter;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/bookings/{id:booking}', requirements: ['id' => Requirement::DIGITS])]
#[IsGranted(BookingVoter::OPEN, 'booking')]
final readonly class ParticipantsController
{
    public function __construct(
        private Participants $participants,
        private PersonPresenter $people,
    ) {
    }

    /** La personne connectée s'inscrit. */
    #[Route('/participation', methods: ['PUT'])]
    #[IsGranted(BookingVoter::PARTICIPATE, 'booking')]
    public function join(Booking $booking, #[CurrentUser] User $user): JsonResponse
    {
        if (!$this->participants->join($booking, $user)) {
            throw new ApiProblem(409, 'Réservation complète');
        }

        return new JsonResponse(null, 204);
    }

    #[Route('/participation', methods: ['DELETE'])]
    #[IsGranted(BookingVoter::PARTICIPATE, 'booking')]
    public function leave(Booking $booking, #[CurrentUser] User $user): JsonResponse
    {
        $this->participants->leave($booking, $user);

        return new JsonResponse(null, 204);
    }

    #[Route('/participants', methods: ['GET'])]
    #[IsGranted(BookingVoter::REGISTER_OTHERS, 'booking')]
    public function choices(Booking $booking): JsonResponse
    {
        $registered = $this->participants->of($booking);

        return new JsonResponse(['people' => $this->people->choices($registered), 'registered' => array_map(strtoupper(...), $registered)]);
    }

    #[Route('/participants', methods: ['PUT'])]
    #[IsGranted(BookingVoter::REGISTER_OTHERS, 'booking')]
    public function register(Booking $booking, #[MapRequestPayload] ParticipantList $list, #[CurrentUser] User $user): JsonResponse
    {
        $logins = array_values(array_unique($list->logins));
        $registered = array_map(strtoupper(...), $this->participants->of($booking));
        if (\count($logins) > $booking->maxParticipants()) {
            $free = max(0, $booking->maxParticipants() - \count($registered));
            throw new ApiProblem(422, "Enregistrement impossible : vous ne pouvez inscrire que $free nouveaux participants !");
        }
        if ([] !== array_diff($logins, array_column($this->people->choices(), 'login'), $registered)) {
            throw new ApiProblem(400, 'invalid_parameters');
        }
        $this->participants->replace($booking, $logins, $user);

        return new JsonResponse(null, 204);
    }
}
