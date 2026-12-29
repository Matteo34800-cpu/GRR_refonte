<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\Booking;
use App\Booking\BookingHistory;
use App\Booking\BookingTime;
use App\Booking\HistoryEntry;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

/** Historique d'une réservation, tel que le site l'affiche. */
final readonly class HistoryView
{
    public function __construct(private BookingHistory $history, private BookingTime $time, private HtmlSanitizerInterface $sanitizer)
    {
    }

    /** @return list<array{at: string, action: ?string, login: string, detailsHtml: string, recipient: ?string, failed: bool, mailId: ?int}> */
    public function of(Booking $booking): array
    {
        return array_map(fn (HistoryEntry $entry): array => [
            'at' => $this->time->local($entry->time)->format('Y-m-d H:i:s'),
            'action' => $entry->action?->key(),
            'login' => $entry->login,
            'detailsHtml' => $this->sanitizer->sanitize($entry->detailsHtml),
            'recipient' => $entry->recipient?->key(),
            'failed' => $entry->failed,
            'mailId' => $entry->mailId,
        ], $this->history->of($booking));
    }
}
