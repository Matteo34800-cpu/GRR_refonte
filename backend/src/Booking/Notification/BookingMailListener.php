<?php

declare(strict_types=1);

namespace App\Booking\Notification;

use App\Booking\Booking;
use App\Booking\BookingAction;
use App\Booking\BookingSaved;
use App\Booking\BookingsDeleted;
use App\Booking\BookingsModerated;
use App\Booking\DeletionCause;
use App\Mail\HtmlValue;
use App\Settings\Settings;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Choisit le mail à envoyer après chaque changement d'une réservation. */
final readonly class BookingMailListener
{
    public function __construct(private BookingNotifier $notifier, private TranslatorInterface $translator, private Settings $settings)
    {
    }

    #[AsEventListener]
    public function onSaved(BookingSaved $event): void
    {
        if (!$event->isNotified) {
            return;
        }
        $kind = match (true) {
            $event->booking->awaitsModeration() => NotificationKind::AwaitingModeration,
            BookingAction::Created === $event->action => NotificationKind::Created,
            default => NotificationKind::Changed,
        };
        $this->notifier->notify($kind, $event->booking, $event->by, $event->previousRoom);
    }

    #[AsEventListener]
    public function onDeleted(BookingsDeleted $event): void
    {
        if (\in_array($event->cause, [DeletionCause::Replaced, DeletionCause::DayClosed], true)) {
            return;
        }
        $kind = DeletionCause::NotConfirmed === $event->cause ? NotificationKind::Expired : NotificationKind::Deleted;
        foreach (self::onePerSeries($event->bookings) as $booking) {
            $this->notifier->notify($kind, $booking, $event->by);
        }
    }

    #[AsEventListener]
    public function onModerated(BookingsModerated $event): void
    {
        $locale = $event->by->locale() ?: $this->settings->string('default_language');
        $t = fn (string $key): string => $this->translator->trans($key, locale: $locale);
        $extra = [
            'decisionmoderation' => $t($event->isAccepted ? 'moderation_acceptee' : 'moderation_refusee'),
            'decisionmotif' => new HtmlValue('' === $event->reason ? '' : $t('motif').$t('deux_points').'<br>'.nl2br(htmlspecialchars($event->reason))),
        ];
        foreach (self::onePerSeries($event->bookings) as $booking) {
            $this->notifier->notify(NotificationKind::Moderated, $booking, $event->by, extra: $extra);
        }
    }

    /**
     * Un seul mail pour toute une série.
     *
     * @param list<Booking> $bookings
     *
     * @return list<Booking>
     */
    private static function onePerSeries(array $bookings): array
    {
        $kept = [];
        foreach ($bookings as $booking) {
            $kept[null === $booking->seriesId() ? "booking-{$booking->id()}" : "series-{$booking->seriesId()}"] ??= $booking;
        }

        return array_values($kept);
    }
}
