<?php

declare(strict_types=1);

namespace App\Booking\Notification;

use App\Booking\BookingDeletion;
use App\Booking\BookingRepository;
use App\Booking\DeletionCause;
use App\Settings\Settings;
use App\Task\DailyTask;

/** Supprime une fois par jour les réservations « sous réserve » qui n'ont pas été confirmées à temps. */
final readonly class UnconfirmedBookingsTask implements DailyTask
{
    private const LAST_RUN = 'date_verify_reservation';

    public function __construct(private BookingRepository $bookings, private BookingDeletion $deletion, private Settings $settings)
    {
    }

    public function run(\DateTimeImmutable $now): ?string
    {
        $today = $now->setTime(0, 0)->getTimestamp();
        if ($this->settings->int(self::LAST_RUN) >= $today) {
            return null;
        }
        $expired = $this->bookings->unconfirmedBefore($today);
        $this->deletion->remove($expired, null, DeletionCause::NotConfirmed);
        $this->settings->write(self::LAST_RUN, (string) $today);

        return \sprintf('Réservations non confirmées supprimées : %d', \count($expired));
    }
}
