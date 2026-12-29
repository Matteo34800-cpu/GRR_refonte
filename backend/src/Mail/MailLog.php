<?php

declare(strict_types=1);

namespace App\Mail;

use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/** Journal des mails envoyés, montré à l'administrateur et dans l'historique des réservations. */
final readonly class MailLog
{
    private const TEXT_LENGTH = 255;

    public function __construct(private Connection $connection, private Tables $tables, private ClockInterface $clock)
    {
    }

    /** @param list<string> $to */
    public function add(MailMessage $message, string $from, array $to, string $html, ?LoggedBooking $booking, string $error): void
    {
        $mask = static fn (string $text): string => '' === $message->secret ? $text : str_replace($message->secret, '******', $text);
        $this->connection->insert($this->tables->name('log_mail'), [
            'date' => $this->clock->now()->getTimestamp(),
            'de' => mb_substr($from, 0, self::TEXT_LENGTH),
            'a' => mb_substr(implode(';', $to), 0, self::TEXT_LENGTH),
            'sujet' => mb_substr($mask($message->subject), 0, self::TEXT_LENGTH),
            'message' => $mask($html),
            'template' => "mails_{$message->template}_$message->locale",
            'idresa' => $booking?->id,
            'type' => $booking?->recipient,
            'erreur' => $error,
        ]);
    }
}
