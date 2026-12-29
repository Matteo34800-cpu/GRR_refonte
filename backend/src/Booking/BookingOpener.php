<?php

declare(strict_types=1);

namespace App\Booking;

use App\Access\UserAccess;
use App\Access\UserAccessLoader;
use App\Shared\Api\ApiProblem;
use App\User\User;

/** Retrouve une réservation pour une personne qui a le droit d'ouvrir sa fiche. */
final readonly class BookingOpener
{
    public function __construct(private BookingRepository $bookings, private BookingRules $rules, private UserAccessLoader $accessLoader)
    {
    }

    /**
     * @return array{Booking, UserAccess}
     *
     * @throws ApiProblem si la réservation est inconnue, supprimée ou interdite
     */
    public function open(int $id, ?User $user): array
    {
        $booking = $this->bookings->find($id) ?? throw new ApiProblem(404, 'invalid_entry_id');
        $access = $this->accessLoader->load($user);
        if (!$this->rules->canOpen($user, $access, $booking)) {
            throw new ApiProblem(403, 'norights');
        }
        if ($booking->isDeleted()) {
            throw new ApiProblem(410, 'Réservation supprimée');
        }

        return [$booking, $access];
    }
}
