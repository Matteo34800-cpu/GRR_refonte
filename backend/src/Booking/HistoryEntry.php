<?php

declare(strict_types=1);

namespace App\Booking;

final readonly class HistoryEntry
{
    /**
     * @param string $detailsHtml à nettoyer avant affichage
     * @param ?int   $mailId      dans le journal des mails
     */
    public function __construct(
        public int $time,
        public ?BookingAction $action,
        public string $login,
        public string $detailsHtml,
        public ?MailRecipient $recipient = null,
        public bool $failed = false,
        public ?int $mailId = null,
    ) {
    }
}
