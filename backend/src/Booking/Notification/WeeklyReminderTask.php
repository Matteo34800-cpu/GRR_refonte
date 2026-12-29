<?php

declare(strict_types=1);

namespace App\Booking\Notification;

use App\Settings\Settings;
use App\Task\DailyTask;

final readonly class WeeklyReminderTask implements DailyTask
{
    private const NEXT_RUN = 'nextalertemailhebdo';

    public function __construct(private WeeklyReminder $reminder, private BookingNotifier $notifier, private Settings $settings)
    {
    }

    public function run(\DateTimeImmutable $now): ?string
    {
        if (!$this->notifier->isEnabled() || !$this->settings->mailEnabled() || $this->settings->int(self::NEXT_RUN) > $now->getTimestamp()) {
            return null;
        }
        $this->reminder->send();
        $this->settings->write(self::NEXT_RUN, (string) $now->modify('next monday')->getTimestamp());

        return 'Rappel de la semaine envoyé';
    }
}
