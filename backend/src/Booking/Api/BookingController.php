<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingDeletion;
use App\Booking\BookingSheet;
use App\Booking\BookingVoter;
use App\Booking\DeletionScope;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/bookings/{id:booking}', requirements: ['id' => Requirement::DIGITS])]
#[IsGranted(BookingVoter::OPEN, 'booking')]
final readonly class BookingController
{
    #[Route(methods: ['GET'])]
    public function sheet(Booking $booking, #[CurrentUser] ?User $user, UserAccess $access, BookingSheet $sheet): JsonResponse
    {
        return new JsonResponse($sheet->build($booking, $user, $access));
    }

    /** « scope » : single (par défaut), following ou series. */
    #[Route(methods: ['DELETE'])]
    public function delete(
        Booking $booking,
        #[CurrentUser] ?User $user,
        UserAccess $access,
        BookingDeletion $deletion,
        AuthorizationCheckerInterface $authorization,
        #[MapQueryParameter(validationFailedStatusCode: 400)] DeletionScope $scope = DeletionScope::Single,
    ): JsonResponse {
        // D'une série, on supprime ce que l'on peut
        if (DeletionScope::Single === $scope && !$authorization->isGranted(BookingVoter::DELETE, $booking)) {
            throw new AccessDeniedException();
        }

        return new JsonResponse(['deleted' => $deletion->delete($booking, $scope, $user, $access)]);
    }

    #[Route('/history', methods: ['GET'])]
    #[IsGranted(BookingVoter::SEE_HISTORY, 'booking')]
    public function history(Booking $booking, HistoryView $history): JsonResponse
    {
        return new JsonResponse(['entries' => $history->of($booking)]);
    }
}
