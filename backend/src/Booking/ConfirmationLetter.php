<?php

declare(strict_types=1);

namespace App\Booking;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Settings\PublicImage;
use App\Settings\PublicImages;
use App\Settings\Settings;
use App\Shared\Pdf\PdfRenderer;
use Doctrine\ORM\EntityManagerInterface;
use Twig\Environment;

/** Lettre en PDF qui confirme une réservation à son bénéficiaire. */
final readonly class ConfirmationLetter
{
    public function __construct(
        private Environment $twig,
        private PdfRenderer $pdf,
        private PublicImages $images,
        private BookingTime $time,
        private EntityManagerInterface $entityManager,
        private Settings $settings,
    ) {
    }

    public function canWrite(UserAccess $access, Booking $booking): bool
    {
        return $this->settings->bool('pdf') && $access->levelOn($booking->room())->atLeast(AccessLevel::User);
    }

    /** @param list<string> $recipient nom et adresse, ligne par ligne */
    public function write(Booking $booking, array $recipient): string
    {
        $area = $booking->room()->area();
        $series = null === $booking->seriesId() ? null : $this->entityManager->find(BookingSeries::class, $booking->seriesId());
        $logo = $this->images->path(PublicImage::Logo);

        return $this->pdf->render($this->twig->render('booking/confirmation_letter.html.twig', [
            'logo' => null === $logo ? null : PdfRenderer::image($logo),
            'sender' => $this->settings->string('company'),
            'recipient' => array_filter($recipient, static fn (string $line): bool => '' !== $line),
            'requestedOn' => self::format($booking->updatedAt()),
            'room' => $booking->room()->name(),
            'startDay' => self::format($this->time->local($booking->start())),
            'startTime' => $this->time->start($booking->start(), $area)['time'],
            'endDay' => self::format($this->time->local($booking->end())),
            'endTime' => $this->time->end($booking->end(), $area)['time'],
            'series' => null === $series ? null : [
                'weekday' => self::format($this->time->local($series->start()), 'EEEE'),
                'lastDay' => self::format($this->time->local($series->lastDay())),
            ],
        ]), 'Reservation '.$booking->id());
    }

    /** La lettre est toujours en français. */
    private static function format(\DateTimeInterface $date, string $pattern = 'EEEE dd MMMM y'): string
    {
        return (string) \IntlDateFormatter::formatObject($date, $pattern, 'fr_FR');
    }
}
