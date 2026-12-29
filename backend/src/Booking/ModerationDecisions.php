<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use App\User\User;
use Doctrine\DBAL\Connection;

/** Dernière décision prise sur chaque réservation, avec une copie de la réservation telle qu'elle était à ce moment. */
final readonly class ModerationDecisions
{
    private const COPIED = [
        'id', 'start_time', 'end_time', 'entry_type', 'repeat_id', 'room_id', 'timestamp', 'create_by', 'beneficiaire', 'beneficiaire_ext',
        'name', 'type', 'description', 'statut_entry', 'option_reservation', 'overload_desc', 'moderate',
    ];
    private const LOGIN_LENGTH = 40;

    public function __construct(private Connection $connection, private Tables $tables)
    {
    }

    /** La réservation doit déjà être enregistrée avec son nouvel état. */
    public function record(Booking $booking, User $moderator, string $reason = ''): void
    {
        $copied = implode(', ', self::COPIED);
        $this->connection->executeStatement(\sprintf(
            'REPLACE INTO %1$s (%2$s, login_moderateur, motivation_moderation) SELECT %2$s, ?, ? FROM %3$s WHERE id = ?',
            $this->tables->name('entry_moderate'),
            $copied,
            $this->tables->name('entry'),
        ), [mb_substr($moderator->getUserIdentifier(), 0, self::LOGIN_LENGTH), StoredText::encode($reason), $booking->id()]);
    }

    /** @return array{login: string, reason: string}|null */
    public function of(Booking $booking): ?array
    {
        /** @var array{login_moderateur: string, motivation_moderation: string}|false $row */
        $row = $this->connection->fetchAssociative(
            \sprintf('SELECT login_moderateur, motivation_moderation FROM %s WHERE id = ?', $this->tables->name('entry_moderate')),
            [$booking->id()],
        );

        return $row ? ['login' => $row['login_moderateur'], 'reason' => StoredText::decode($row['motivation_moderation'])] : null;
    }
}
