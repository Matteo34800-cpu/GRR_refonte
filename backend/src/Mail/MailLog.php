<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\Settings;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/** Journal des mails envoyés, montré à l'administrateur et dans l'historique des réservations. */
final readonly class MailLog
{
    private const TEXT_LENGTH = 255;
    private const EXCERPT_LENGTH = 50;

    public function __construct(private Connection $connection, private Tables $tables, private ClockInterface $clock, private Settings $settings, private int $maxDays)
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

    /** @return list<array{id: int, date: string, to: string, subject: string, hasFailed: bool}> les plus récents d'abord */
    public function latest(int $count): array
    {
        $rows = $this->connection->fetchAllAssociative(
            "SELECT idlogmail, date, a, sujet, erreur FROM {$this->tables->name('log_mail')} ORDER BY date DESC, idlogmail DESC LIMIT $count",
        );

        return array_map(fn (array $row): array => [
            'id' => (int) $row['idlogmail'],
            'date' => $this->time((int) $row['date'])->format('Y-m-d H:i'),
            'to' => $row['a'],
            'subject' => self::subject($row['sujet']),
            'hasFailed' => '' !== $row['erreur'],
        ], $rows);
    }

    /** @return list<array{id: int, date: string, from: string, to: string, subject: string, excerpt: string, bookingId: ?int, error: string}> tout le journal, le plus récent d'abord */
    public function all(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            "SELECT idlogmail, date, de, a, sujet, LEFT(message, 1000) AS message, idresa, erreur FROM {$this->tables->name('log_mail')} ORDER BY date DESC, idlogmail DESC",
        );

        return array_map(fn (array $row): array => [
            ...$this->envelope($row),
            'excerpt' => mb_substr(trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $row['message'])), \ENT_QUOTES))), 0, self::EXCERPT_LENGTH),
        ], $rows);
    }

    /** @return array{id: int, date: string, from: string, to: string, subject: string, html: string, template: string, recipient: ?int, bookingId: ?int, error: string}|null */
    public function find(int $id): ?array
    {
        $row = $this->connection->fetchAssociative("SELECT * FROM {$this->tables->name('log_mail')} WHERE idlogmail = ?", [$id]);

        return $row ? [
            ...$this->envelope($row),
            'html' => $row['message'],
            'template' => $row['template'],
            'recipient' => null === $row['type'] ? null : (int) $row['type'],
        ] : null;
    }

    /** Durée de conservation la plus longue que l'administrateur peut choisir, en jours. Null sans limite. */
    public function maxDays(): ?int
    {
        return $this->maxDays > 0 ? $this->maxDays : null;
    }

    /** Efface ce qui est plus ancien que la durée choisie dans l'administration. */
    public function purge(): void
    {
        $days = min(array_filter([$this->settings->int('log_mail_jours'), $this->maxDays], static fn (int $limit): bool => $limit > 0) ?: [0]);
        if ($days > 0) {
            $this->connection->executeStatement("DELETE FROM {$this->tables->name('log_mail')} WHERE date < ?", [$this->clock->now()->modify("-$days days")->getTimestamp()]);
        }
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{id: int, date: string, from: string, to: string, subject: string, bookingId: ?int, error: string}
     */
    private function envelope(array $row): array
    {
        /* @var array{idlogmail: int, date: int, de: string, a: string, sujet: string, idresa: ?int, erreur: string} $row */
        return [
            'id' => (int) $row['idlogmail'],
            'date' => $this->time((int) $row['date'])->format('Y-m-d H:i:s'),
            'from' => $row['de'],
            'to' => $row['a'],
            'subject' => self::subject($row['sujet']),
            'bookingId' => null === $row['idresa'] ? null : (int) $row['idresa'],
            'error' => $row['erreur'],
        ];
    }

    private function time(int $timestamp): \DateTimeImmutable
    {
        return (new \DateTimeImmutable("@$timestamp"))->setTimezone($this->settings->timezone());
    }

    /** L'ancienne version enregistrait l'objet codé pour l'envoi. */
    private static function subject(string $stored): string
    {
        return str_contains($stored, '=?') ? mb_decode_mimeheader($stored) : $stored;
    }
}
