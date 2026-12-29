<?php

declare(strict_types=1);

namespace App\Booking\Notification;

use App\Booking\BookingRepository;
use App\Settings\Settings;
use App\Task\DailyTask;

/** Réclame une fois par jour les ressources empruntées qui n'ont pas été rendues. */
final readonly class LateBorrowingsTask implements DailyTask
{
    private const LAST_RUN = 'date_verify_reservation2';

    public function __construct(private BookingRepository $bookings, private BookingNotifier $notifier, private Settings $settings)
    {
    }

    public function run(\DateTimeImmutable $now): ?string
    {
        $today = $now->setTime(0, 0)->getTimestamp();
        if ($this->settings->int(self::LAST_RUN) >= $today) {
            return null;
        }
        $late = $this->bookings->lateBefore($today);
        foreach ($late as $booking) {
            $this->notifier->notify(NotificationKind::Late, $booking);
        }
        $this->settings->write(self::LAST_RUN, (string) $today);

        return \sprintf('Ressources en retard : %d', \count($late));
    }
}
