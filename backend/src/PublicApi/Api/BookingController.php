<?php

declare(strict_types=1);

namespace App\PublicApi\Api;

use App\Access\UserAccess;
use App\Access\UserAccessLoader;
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
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1', requirements: ['id' => '\d+'], stateless: true)]
final readonly class BookingController
{
    /** Au-delà, la réponse est coupée et le dit. */
    private const MAX_RESULTS = 2000;

    public function __construct(
        private Catalog $catalog,
        private BookingRepository $bookings,
        private BookingView $view,
        private BookingRules $rules,
        private UserAccessLoader $accessLoader,
        private Settings $settings,
        private ClockInterface $clock,
    ) {
    }

    /** Réservations d'une ressource (« room_id »), d'un domaine (« area_id ») ou de tout ce qui est visible, entre « from » et « to ». */
    #[Route('/entries', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $access = $this->accessLoader->load($user);
        [$start, $end] = Input::period($request, $this->now()->setTime(0, 0), 7);
        $rooms = $this->catalog->search($access, Input::optionalId($request, 'room_id'), Input::optionalId($request, 'area_id'));
        $bookings = $this->bookings->between($rooms, $start->getTimestamp(), $end->getTimestamp(), limit: self::MAX_RESULTS + 1);

        return self::page($this->view->summaries($bookings, $user, $access), $start, $end);
    }

    /** Réservations que la personne a créées ou dont elle est bénéficiaire. */
    #[Route('/me/entries', methods: ['GET'])]
    public function mine(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $access = $this->accessLoader->load($user);
        [$start, $end] = Input::period($request, $this->now(), 90);
        $bookings = $this->bookings->between($this->catalog->search($access, null, null), $start->getTimestamp(), $end->getTimestamp(), $user, self::MAX_RESULTS + 1);
        $entries = array_map(
            fn (array $entry, Booking $booking): array => [...$entry, 'can_delete' => $this->rules->canDelete($user, $access, $booking)],
            $this->view->summaries($bookings, $user, $access),
            $bookings,
        );

        return self::page($entries, $start, $end);
    }

    #[Route('/entries/{id}', methods: ['GET'])]
    public function show(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $access = $this->accessLoader->load($user);

        return new JsonResponse(['data' => $this->view->full($this->booking($id, $access), $user, $access)]);
    }

    #[Route('/entries', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] User $user, BookingCreation $creation): JsonResponse
    {
        $access = $this->accessLoader->load($user);
        $booking = $creation->create(Input::body($request), $user, $access);

        return new JsonResponse(['data' => $this->view->full($booking, $user, $access)], 201, ['Location' => $request->getUriForPath('/api/v1/entries/'.$booking->id())]);
    }

    /** « series » : 0 pour cette réservation, 1 pour toute sa série, 2 pour elle et les suivantes. */
    #[Route('/entries/{id}', methods: ['DELETE'])]
    public function delete(int $id, Request $request, #[CurrentUser] User $user, BookingDeletion $deletion): Response
    {
        $access = $this->accessLoader->load($user);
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
