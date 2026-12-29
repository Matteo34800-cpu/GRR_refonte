<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\Booking;
use App\Booking\BookingOpener;
use App\Booking\BookingRules;
use App\Booking\Participants;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\PersonPresenter;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/bookings/{id}', requirements: ['id' => '\d+'])]
final readonly class ParticipantsController
{
    public function __construct(
        private BookingOpener $opener,
        private BookingRules $rules,
        private Participants $participants,
        private PersonPresenter $people,
    ) {
    }

    /** La personne connectée s'inscrit. */
    #[Route('/participation', methods: ['PUT'])]
    public function join(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        [$booking, $user] = $this->openToParticipate($id, $user);
        if (!$this->participants->join($booking, $user)) {
            throw new ApiProblem(409, 'Réservation complète');
        }

        return new JsonResponse(null, 204);
    }

    #[Route('/participation', methods: ['DELETE'])]
    public function leave(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        [$booking, $user] = $this->openToParticipate($id, $user);
        $this->participants->leave($booking, $user);

        return new JsonResponse(null, 204);
    }

    #[Route('/participants', methods: ['GET'])]
    public function choices(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        [$booking] = $this->openToRegisterOthers($id, $user);
        $registered = $this->participants->of($booking);

        return new JsonResponse(['people' => $this->people->choices($registered), 'registered' => array_map(strtoupper(...), $registered)]);
    }

    /** « logins » : liste complète des participants, qui remplace la précédente. */
    #[Route('/participants', methods: ['PUT'])]
    public function register(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        [$booking, $user] = $this->openToRegisterOthers($id, $user);
        $logins = Payload::of($request)->strings('logins');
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

    /** @return array{Booking, User} */
    private function openToParticipate(int $id, ?User $user): array
    {
        [$booking, $access] = $this->opener->open($id, $user);
        if (null === $user || !$this->rules->canParticipate($user, $access, $booking)) {
            throw new ApiProblem(403, 'norights');
        }

        return [$booking, $user];
    }

    /** @return array{Booking, User} */
    private function openToRegisterOthers(int $id, ?User $user): array
    {
        [$booking, $access] = $this->opener->open($id, $user);
        if (null === $user || !$this->rules->canRegisterOthers($user, $access, $booking)) {
            throw new ApiProblem(403, 'norights');
        }

        return [$booking, $user];
    }
}
