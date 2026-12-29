<?php

declare(strict_types=1);

namespace App\Booking\Notification;

use App\Booking\BookingDeletion;
use App\Booking\BookingRepository;
use App\Booking\DeletionCause;
use App\Settings\Settings;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/** À lancer régulièrement par le planificateur du serveur. Chaque tâche ne se fait qu'une fois par jour, ou par semaine pour le rappel. */
#[AsCommand('app:daily-tasks', 'Supprime les réservations non confirmées, réclame les ressources en retard et envoie le rappel de la semaine')]
final class DailyTasksCommand extends Command
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BookingDeletion $deletion,
        private readonly BookingNotifier $notifier,
        private readonly WeeklyReminder $reminder,
        private readonly Settings $settings,
        private readonly ClockInterface $clock,
    ) {
        parent::__construct();
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $now = $this->clock->now()->setTimezone($this->settings->timezone());
        $today = $now->setTime(0, 0);

        if ($this->settings->int('date_verify_reservation') < $today->getTimestamp()) {
            $expired = $this->bookings->unconfirmedBefore($today->getTimestamp());
            $this->deletion->remove($expired, null, DeletionCause::NotConfirmed);
            $this->settings->write('date_verify_reservation', (string) $today->getTimestamp());
            $io->writeln(\sprintf('Réservations non confirmées supprimées : %d', \count($expired)));
        }
        if ($this->settings->int('date_verify_reservation2') < $today->getTimestamp()) {
            $late = $this->bookings->lateBefore($today->getTimestamp());
            foreach ($late as $booking) {
                $this->notifier->notify(NotificationKind::Late, $booking);
            }
            $this->settings->write('date_verify_reservation2', (string) $today->getTimestamp());
            $io->writeln(\sprintf('Ressources en retard : %d', \count($late)));
        }
        if ($this->notifier->isEnabled() && $this->settings->mailEnabled() && $this->settings->int('nextalertemailhebdo') <= $now->getTimestamp()) {
            $this->reminder->send();
            $this->settings->write('nextalertemailhebdo', (string) $now->modify('next monday')->getTimestamp());
            $io->writeln('Rappel de la semaine envoyé');
        }

        return Command::SUCCESS;
    }
}
