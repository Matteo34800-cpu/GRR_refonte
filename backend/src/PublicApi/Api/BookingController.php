<?php

declare(strict_types=1);

namespace App\PublicApi\Api;

use App\Access\UserAccess;
use App\ApiDocumentation\Answer;
use App\Booking\Booking;
use App\Booking\BookingDeletion;
use App\Booking\BookingRepository;
use App\Booking\BookingRules;
use App\Booking\DeletionScope;
use App\PublicApi\BookingCreation;
use App\PublicApi\Catalog;
use App\PublicApi\Input;
use App\PublicApi\PublicApiProblem;
use App\PublicApi\View\BookingView;
use App\Settings\Settings;
use App\User\User;
use OpenApi\Attributes as OA;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[OA\Tag('Réservations')]
#[OA\Response(response: 'default', ref: '#/components/responses/Refusal')]
#[Route('/api/v1', requirements: ['id' => Requirement::DIGITS], stateless: true)]
final readonly class BookingController
{
    /** Au-delà, la réponse est coupée et le dit. */
    private const MAX_RESULTS = 2000;

    public function __construct(
        private Catalog $catalog,
        private BookingRepository $bookings,
        private BookingView $view,
        private BookingRules $rules,
        private Settings $settings,
        private ClockInterface $clock,
    ) {
    }

    /** Réservations d'une ressource, d'un domaine ou de tout ce qui est visible, sur sept jours par défaut. */
    #[OA\Parameter(ref: '#/components/parameters/from')]
    #[OA\Parameter(ref: '#/components/parameters/to')]
    #[OA\QueryParameter(name: 'room_id', description: 'Seulement cette ressource', schema: new OA\Schema(type: 'integer'))]
    #[OA\QueryParameter(name: 'area_id', description: 'Seulement ce domaine', schema: new OA\Schema(type: 'integer'))]
    #[Answer('Booking', 'Réservations', isList: true, meta: 'Period')]
    #[Route('/entries', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] User $user, UserAccess $access): JsonResponse
    {
        [$start, $end] = Input::period($request, $this->now()->setTime(0, 0), 7);
        $rooms = $this->catalog->search($access, Input::optionalId($request, 'room_id'), Input::optionalId($request, 'area_id'));
        $bookings = $this->bookings->between($rooms, $start->getTimestamp(), $end->getTimestamp(), limit: self::MAX_RESULTS + 1);

        return self::page($this->view->summaries($bookings, $user, $access), $start, $end);
    }

    /** Réservations que la personne a créées ou dont elle est bénéficiaire, sur 90 jours par défaut. */
    #[OA\Parameter(ref: '#/components/parameters/from')]
    #[OA\Parameter(ref: '#/components/parameters/to')]
    #[Answer('Booking', 'Réservations', isList: true, meta: 'Period')]
    #[Route('/me/entries', methods: ['GET'])]
    public function mine(Request $request, #[CurrentUser] User $user, UserAccess $access): JsonResponse
    {
        [$start, $end] = Input::period($request, $this->now(), 90);
        $bookings = $this->bookings->between($this->catalog->search($access, null, null), $start->getTimestamp(), $end->getTimestamp(), $user, self::MAX_RESULTS + 1);
        $entries = array_map(
            fn (array $entry, Booking $booking): array => [...$entry, 'can_delete' => $this->rules->canDelete($user, $access, $booking)],
            $this->view->summaries($bookings, $user, $access),
            $bookings,
        );

        return self::page($entries, $start, $end);
    }

    /** Une réservation. */
    #[Answer('Booking', 'Réservation')]
    #[Route('/entries/{id}', methods: ['GET'])]
    public function show(int $id, #[CurrentUser] User $user, UserAccess $access): JsonResponse
    {
        return new JsonResponse(['data' => $this->view->full($this->booking($id, $access), $user, $access)]);
    }

    /** Réserve, avec les mêmes règles que le formulaire de GRR. */
    #[OA\RequestBody(ref: '#/components/requestBodies/NewBooking')]
    #[Answer('Booking', 'Réservation créée', status: 201)]
    #[Route('/entries', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] User $user, UserAccess $access, BookingCreation $creation): JsonResponse
    {
        $booking = $creation->create(Input::body($request), $user, $access);

        return new JsonResponse(['data' => $this->view->full($booking, $user, $access)], 201, ['Location' => $request->getUriForPath('/api/v1/entries/'.$booking->id())]);
    }

    /** Supprime une réservation, seule ou avec sa série. */
    #[OA\QueryParameter(name: 'series', description: '0 : cette réservation, 1 : toute sa série, 2 : elle et les suivantes', schema: new OA\Schema(type: 'integer', enum: [0, 1, 2], default: 0))]
    #[OA\Response(response: 204, description: 'Réservation supprimée')]
    #[Route('/entries/{id}', methods: ['DELETE'])]
    public function delete(int $id, Request $request, #[CurrentUser] User $user, UserAccess $access, BookingDeletion $deletion): Response
    {
        $scopes = match ($request->query->getString('series', '0')) {
            '0' => [DeletionScope::Single],
            '1' => [DeletionScope::Series],
            '2' => [DeletionScope::Following, DeletionScope::Single],
            default => throw new PublicApiProblem(400, 'invalid_parameter', '« series » vaut 0 (cette réservation), 1 (toute la série) ou 2 (celle-ci et les suivantes).'),
        };
        $booking = $this->booking($id, $access);
        if (!$this->rules->canDelete($user, $access, $booking)) {
            throw new PublicApiProblem(403, 'delete_not_allowed', 'Vous ne pouvez pas supprimer cette réservation.');
        }
        if (null === $booking->seriesId()) {
            $scopes = [DeletionScope::Single];
        }
        foreach ($scopes as $scope) {
            $deletion->delete($booking, $scope, $user, $access);
        }

        return new Response(status: 204);
    }

    private function booking(int $id, UserAccess $access): Booking
    {
        $booking = $this->bookings->find($id);

        return null !== $booking && !$booking->isDeleted() && $this->catalog->isVisible($booking->room(), $access)
            ? $booking
            : throw PublicApiProblem::notFound('Réservation introuvable.');
    }

    private function now(): \DateTimeImmutable
    {
        return $this->clock->now()->setTimezone($this->settings->timezone());
    }

    /** @param list<array<string, mixed>> $entries */
    private static function page(array $entries, \DateTimeImmutable $start, \DateTimeImmutable $end): JsonResponse
    {
        $kept = \array_slice($entries, 0, self::MAX_RESULTS);

        return new JsonResponse(['data' => $kept, 'meta' => [
            'from' => $start->format(\DATE_ATOM),
            'to' => $end->format(\DATE_ATOM),
            'count' => \count($kept),
            'truncated' => \count($entries) > self::MAX_RESULTS,
        ]]);
    }
}
