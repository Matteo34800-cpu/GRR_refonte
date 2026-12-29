<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Database\Tables;
use App\User\User;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/** Journal des actions faites sur chaque réservation et des mails envoyés à son sujet. */
final readonly class BookingHistory
{
    public function __construct(private Connection $connection, private Tables $tables, private ClockInterface $clock)
    {
    }

    public function add(Booking $booking, BookingAction $action, ?User $user, string $detailsHtml = ''): void
    {
        $this->connection->insert($this->tables->name('log_resa'), [
            'date' => $this->clock->now()->getTimestamp(),
            'idresa' => $booking->id(),
            'identifiant' => $user?->getUserIdentifier() ?? '',
            'action' => $action->value,
            'infoscomp' => $detailsHtml,
        ]);
    }

    /** @return list<HistoryEntry> de la plus ancienne à la plus récente */
    public function of(Booking $booking): array
    {
        /** @var list<array{date: int, identifiant: string, action: int, infoscomp: string}> $actions */
        $actions = $this->connection->fetchAllAssociative(
            \sprintf('SELECT date, identifiant, action, infoscomp FROM %s WHERE idresa = ? ORDER BY date, idlogresa', $this->tables->name('log_resa')),
            [$booking->id()],
        );
        /** @var list<array{date: int, sujet: string, type: ?int, erreur: string}> $mails */
        $mails = $this->connection->fetchAllAssociative(
            \sprintf('SELECT date, sujet, type, erreur FROM %s WHERE idresa = ? ORDER BY date, idlogmail', $this->tables->name('log_mail')),
            [$booking->id()],
        );
        $entries = [
            ...array_map(static fn (array $row): HistoryEntry => new HistoryEntry(
                (int) $row['date'], BookingAction::tryFrom((int) $row['action']), $row['identifiant'], $row['infoscomp'],
            ), $actions),
            ...array_map(static fn (array $row): HistoryEntry => new HistoryEntry(
                (int) $row['date'], BookingAction::MailSent, '', $row['sujet'], MailRecipient::tryFrom((int) $row['type']), '' !== $row['erreur'],
            ), $mails),
        ];
        usort($entries, static fn (HistoryEntry $a, HistoryEntry $b): int => $a->time <=> $b->time);

        return $entries;
    }
}
