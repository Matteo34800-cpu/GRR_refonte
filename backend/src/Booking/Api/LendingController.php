<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\Booking;
use App\Booking\BookingVoter;
use App\Booking\Borrowing;
use App\Booking\Lending;
use App\Booking\Notification\BookingNotifier;
use App\Booking\Notification\NotificationKind;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(BookingVoter::OPEN, 'booking')]
#[IsGranted(BookingVoter::TRACK_LENDING, 'booking')]
final readonly class LendingController
{
    #[Route('/api/bookings/{id:booking}/lending', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function __invoke(Booking $booking, #[MapRequestPayload] LendingChange $change, #[CurrentUser] ?User $user, Lending $lending, BookingNotifier $notifier): JsonResponse
    {
        $borrowing = null === $change->state ? null : Borrowing::fromKey($change->state);
        if (Borrowing::BorrowedWithReminder === $borrowing && !$lending->canRemind($booking)) {
            throw new ApiProblem(422, 'necessite_fonction_mail_automatique');
        }
        $remindedEmail = $change->remindsNow && $notifier->isEnabled() ? $notifier->beneficiaryEmail($booking) : null;
        $lending->track($booking, $borrowing, $change->isKeyGiven, $change->isMailReceived);

        if (null !== $remindedEmail) {
            $notifier->notify(NotificationKind::Late, $booking, $user);
        }

        return new JsonResponse(['remindedEmail' => $remindedEmail]);
    }
}
