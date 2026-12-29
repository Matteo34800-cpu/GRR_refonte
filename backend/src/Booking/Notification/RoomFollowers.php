<?php

declare(strict_types=1);

namespace App\Booking\Notification;

use App\Access\UserAccessLoader;
use App\Resource\Room;
use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use App\User\User;
use App\User\UserRepository;
use Doctrine\DBAL\Connection;

/** Personnes que l'administrateur fait prévenir des réservations d'une ressource. */
final readonly class RoomFollowers
{
    private string $table;

    public function __construct(private Connection $connection, private Tables $tables, private UserRepository $users, private UserAccessLoader $accessLoader)
    {
        $this->table = $tables->name('j_mailuser_room');
    }

    /** @return list<array{login: string, lastName: string, firstName: string, onEachBooking: bool, weekly: bool}> */
    public function of(Room $room): array
    {
        /** @var list<array{login: string, nom: string, prenom: string, mail_resa: int, mail_hebdo: int}> $rows */
        $rows = $this->connection->fetchAllAssociative(<<<SQL
            SELECT person.login, person.nom, person.prenom, follower.mail_resa, follower.mail_hebdo
            FROM {$this->table} follower JOIN {$this->tables->name('utilisateurs')} person ON person.login = follower.login
            WHERE follower.id_room = ? ORDER BY person.nom, person.prenom
            SQL, [$room->id()]);

        return array_map(static fn (array $row): array => [
            'login' => strtoupper($row['login']),
            'lastName' => StoredText::decode($row['nom']),
            'firstName' => StoredText::decode($row['prenom']),
            'onEachBooking' => 1 === (int) $row['mail_resa'],
            'weekly' => 1 === (int) $row['mail_hebdo'],
        ], $rows);
    }

    /** @return list<User> comptes actifs, avec une adresse et l'accès au domaine, qui ne suivent pas encore la ressource */
    public function candidates(Room $room): array
    {
        $followers = array_column($this->of($room), 'login');
        $area = $room->area();

        return array_values(array_filter($this->users->active(), fn (User $user): bool => '' !== $user->email()
            && !\in_array($user->getUserIdentifier(), $followers, true)
            // Ne pas lire les droits de tout le monde quand le domaine est ouvert à tous
            && (!$area->isRestricted() || $this->accessLoader->load($user)->canSeeArea($area))));
    }

    public function add(Room $room, User $user): void
    {
        $this->connection->insert($this->table, ['login' => $user->getUserIdentifier(), 'id_room' => $room->id()]);
    }

    public function change(Room $room, string $login, bool $onEachBooking, bool $weekly): void
    {
        $this->connection->update($this->table, ['mail_resa' => (int) $onEachBooking, 'mail_hebdo' => (int) $weekly], ['login' => $login, 'id_room' => $room->id()]);
    }

    public function remove(Room $room, string $login): void
    {
        $this->connection->delete($this->table, ['login' => $login, 'id_room' => $room->id()]);
    }
}
