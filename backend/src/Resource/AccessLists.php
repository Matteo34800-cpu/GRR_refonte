<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use Doctrine\DBAL\Connection;

/** Dit qui a des droits particuliers sur un domaine ou une ressource. */
final readonly class AccessLists
{
    public function __construct(private Connection $connection, private Tables $tables)
    {
    }

    /** @return list<array{login: string, name: string, isActive: bool}> */
    public function areaAdministrators(Area $area): array
    {
        return $this->people('j_useradmin_area', 'id_area', $area->id());
    }

    /** @return list<array{login: string, name: string, isActive: bool}> personnes à qui un domaine restreint est ouvert */
    public function areaMembers(Area $area): array
    {
        return $area->isRestricted() ? $this->people('j_user_area', 'id_area', $area->id()) : [];
    }

    /** @return list<array{login: string, name: string, isActive: bool}> */
    public function managers(Room $room): array
    {
        return $this->people('j_user_room', 'id_room', $room->id());
    }

    /** @return list<array{login: string, name: string, isActive: bool}> personnes prévenues par mail des réservations */
    public function followers(Room $room): array
    {
        return $this->people('j_mailuser_room', 'id_room', $room->id());
    }

    /** @return list<array{login: string, name: string, isActive: bool}> seules à pouvoir réserver, si la ressource est restreinte */
    public function bookers(Room $room): array
    {
        return $room->hasBookingList() ? $this->people('j_userbook_room', 'id_room', $room->id()) : [];
    }

    /** @return list<array{login: string, name: string, isActive: bool}> */
    private function people(string $table, string $column, int $id): array
    {
        /** @var list<array{login: string, nom: string, prenom: string, etat: string}> $rows */
        $rows = $this->connection->fetchAllAssociative(\sprintf(
            'SELECT login, nom, prenom, etat FROM %s WHERE login IN (SELECT login FROM %s WHERE %s = ?) ORDER BY nom, prenom',
            $this->tables->name('utilisateurs'),
            $this->tables->name($table),
            $column,
        ), [$id]);

        return array_map(static fn (array $row): array => [
            'login' => $row['login'],
            'name' => StoredText::decode($row['nom'].' '.$row['prenom']),
            'isActive' => 'inactif' !== $row['etat'],
        ], $rows);
    }
}
