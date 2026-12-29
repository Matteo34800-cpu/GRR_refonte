<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\BookingDeletion;
use App\Booking\BookingHistory;
use App\Booking\BookingOpener;
use App\Booking\BookingRules;
use App\Booking\BookingSheet;
use App\Booking\BookingTime;
use App\Booking\DeletionScope;
use App\Booking\HistoryEntry;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/bookings/{id}', requirements: ['id' => '\d+'])]
final readonly class BookingController
{
    public function __construct(private BookingOpener $opener, private BookingRules $rules)
    {
    }

    #[Route(methods: ['GET'])]
    public function sheet(int $id, #[CurrentUser] ?User $user, BookingSheet $sheet): JsonResponse
    {
        [$booking, $access] = $this->opener->open($id, $user);

        return new JsonResponse($sheet->build($booking, $user, $access));
    }

    /** « scope » : single (par défaut), following ou series. */
    #[Route(methods: ['DELETE'])]
    public function delete(int $id, Request $request, #[CurrentUser] ?User $user, BookingDeletion $deletion): JsonResponse
    {
        [$booking, $access] = $this->opener->open($id, $user);
        $scope = DeletionScope::tryFrom($request->query->getString('scope', 'single')) ?? throw new ApiProblem(400, 'invalid_entry_id');
        if (DeletionScope::Single === $scope && !$this->rules->canDelete($user, $access, $booking)) {
            throw new ApiProblem(403, 'norights');
        }

        return new JsonResponse(['deleted' => $deletion->delete($booking, $scope, $user, $access)]);
    }

    #[Route('/history', methods: ['GET'])]
    public function history(int $id, #[CurrentUser] ?User $user, BookingHistory $history, BookingTime $time, HtmlSanitizerInterface $sanitizer): JsonResponse
    {
        [$booking, $access] = $this->opener->open($id, $user);
        if (!$this->rules->canSeeHistory($access, $booking)) {
            throw new ApiProblem(403, 'norights');
        }

        return new JsonResponse(['entries' => array_map(static fn (HistoryEntry $entry): array => [
            'at' => $time->local($entry->time)->format('Y-m-d H:i:s'),
            'action' => $entry->action?->key(),
            'login' => $entry->login,
            'detailsHtml' => $sanitizer->sanitize($entry->detailsHtml),
            'recipient' => $entry->recipient?->key(),
            'failed' => $entry->failed,
        ], $history->of($booking))]);
    }
}
