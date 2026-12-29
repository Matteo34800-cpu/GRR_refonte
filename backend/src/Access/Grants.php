<?php

declare(strict_types=1);

namespace App\Access;

use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use App\User\User;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Enregistre qui a quel droit, et où.
 * Les droits d'un groupe sont recopiés pour chaque membre : syncGroup() est à appeler dès que le groupe change.
 */
final readonly class Grants
{
    public function __construct(private Connection $connection, private Tables $tables)
    {
    }

    /**
     * @param non-empty-list<int> $places
     *
     * @return list<array{login: string, name: string, group: ?string}> personnes qui ont le droit sur tous ces lieux ; « group » : celui dont elles le tiennent
     */
    public function people(Grant $grant, array $places): array
    {
        $rows = $this->connection->fetchAllAssociative(<<<SQL
            SELECT person.login, person.nom, person.prenom, granted.idgroupes, membership.nom AS group_name
            FROM {$this->peopleTable($grant)} granted
            JOIN {$this->tables->name('utilisateurs')} person ON person.login = granted.login
            LEFT JOIN {$this->tables->name('groupes')} membership ON membership.idgroupes = granted.idgroupes
            WHERE granted.{$grant->placeColumn()} IN (?)
            GROUP BY person.login, person.nom, person.prenom, granted.idgroupes, membership.nom
            HAVING COUNT(*) = ?
            ORDER BY person.nom, person.prenom
            SQL, [$places, \count($places)], [ArrayParameterType::INTEGER, 'integer']);

        return array_map(static fn (array $row): array => [
            'login' => strtoupper((string) $row['login']),
            'name' => StoredText::decode($row['nom'].' '.$row['prenom']),
            'group' => 0 === (int) $row['idgroupes'] ? null : StoredText::decode((string) $row['group_name']),
        ], $rows);
    }

    /**
     * @param non-empty-list<int> $places
     *
     * @return list<int> groupes qui ont le droit sur tous ces lieux
     */
    public function groups(Grant $grant, array $places): array
    {
        return $this->integers(
            "SELECT idgroupes FROM {$this->groupsTable($grant)} WHERE {$grant->placeColumn()} IN (?) GROUP BY idgroupes HAVING COUNT(*) = ?",
            [$places, \count($places)],
            [ArrayParameterType::INTEGER, 'integer'],
        );
    }

    /**
     * Le retire à ceux qui l'avaient sur tous ces lieux et ne sont plus dans la liste : un droit limité à quelques-uns est gardé.
     *
     * @param non-empty-list<int> $places
     * @param list<string>        $logins
     */
    public function givePeople(Grant $grant, array $places, array $logins): void
    {
        $individuals = array_filter($this->people($grant, $places), static fn (array $person): bool => null === $person['group']);
        $this->connection->transactional(function () use ($grant, $places, $logins, $individuals): void {
            $this->connection->executeStatement(
                "DELETE FROM {$this->peopleTable($grant)} WHERE idgroupes = 0 AND {$grant->placeColumn()} IN (?) AND login IN (?)",
                [$places, array_values(array_diff(array_column($individuals, 'login'), $logins))],
                [ArrayParameterType::INTEGER, ArrayParameterType::STRING],
            );
            foreach ($places as $place) {
                foreach ($logins as $login) {
                    $this->connection->executeStatement("INSERT IGNORE INTO {$this->peopleTable($grant)} (login, {$grant->placeColumn()}, idgroupes) VALUES (?, ?, 0)", [$login, $place]);
                }
            }
        });
    }

    /**
     * @param non-empty-list<int> $places
     * @param list<int>           $groups
     */
    public function giveGroups(Grant $grant, array $places, array $groups): void
    {
        $removed = array_values(array_diff($this->groups($grant, $places), $groups));
        $this->connection->transactional(function () use ($grant, $places, $groups, $removed): void {
            $this->connection->executeStatement(
                "DELETE FROM {$this->groupsTable($grant)} WHERE {$grant->placeColumn()} IN (?) AND idgroupes IN (?)",
                [$places, $removed],
                [ArrayParameterType::INTEGER, ArrayParameterType::INTEGER],
            );
            foreach ($places as $place) {
                foreach ($groups as $group) {
                    $this->connection->executeStatement("INSERT IGNORE INTO {$this->groupsTable($grant)} (idgroupes, {$grant->placeColumn()}) VALUES (?, ?)", [$group, $place]);
                }
            }
            foreach ([...$removed, ...$groups] as $group) {
                $this->syncGroup($group);
            }
        });
    }

    /** Donne aux membres du groupe exactement ses droits, si leur statut le permet. */
    public function syncGroup(int $group): void
    {
        foreach ($group > 0 ? Grant::cases() : [] as $grant) {
            $this->connection->executeStatement("DELETE FROM {$this->peopleTable($grant)} WHERE idgroupes = ?", [$group]);
            $this->connection->executeStatement(<<<SQL
                INSERT INTO {$this->peopleTable($grant)} (login, {$grant->placeColumn()}, idgroupes)
                SELECT DISTINCT person.login, granted.{$grant->placeColumn()}, granted.idgroupes
                FROM {$this->groupsTable($grant)} granted
                JOIN {$this->tables->name('utilisateurs_groupes')} membership ON membership.idgroupes = granted.idgroupes
                JOIN {$this->tables->name('utilisateurs')} person ON person.login = membership.login COLLATE utf8mb4_general_ci
                WHERE granted.idgroupes = ? AND person.etat != 'inactif' AND person.statut IN (?)
                SQL, [$group, self::statusesOf($grant)], ['integer', ArrayParameterType::STRING]);
        }
    }

    /** Retire tous ses droits à un groupe, et donc à ses membres. */
    public function forgetGroup(int $group): void
    {
        foreach ($group > 0 ? Grant::cases() : [] as $grant) {
            $this->connection->delete($this->groupsTable($grant), ['idgroupes' => $group]);
            $this->connection->delete($this->peopleTable($grant), ['idgroupes' => $group]);
        }
    }

    /** Retire à cette personne les droits que son compte ne lui permet plus. */
    public function trim(User $user): void
    {
        foreach (Grant::cases() as $grant) {
            if (!$user->isActive() || !\in_array($user->status(), $grant->statuses(), true)) {
                $this->connection->delete($this->peopleTable($grant), ['login' => $user->getUserIdentifier()]);
            }
        }
    }

    /** Retire tous ses droits à une personne dont le compte est supprimé. */
    public function forgetPerson(string $login): void
    {
        foreach (Grant::cases() as $grant) {
            $this->connection->delete($this->peopleTable($grant), ['login' => $login]);
        }
    }

    /** @return list<string> identifiants, en majuscules, de tous ceux qui ont ce droit quelque part */
    public function logins(Grant $grant): array
    {
        /** @var list<string> $logins */
        $logins = $this->connection->fetchFirstColumn("SELECT DISTINCT UPPER(login) FROM {$this->peopleTable($grant)}");

        return $logins;
    }

    /** @return list<int> lieux où cette personne a ce droit */
    public function placesOf(User $user, Grant $grant): array
    {
        return $this->integers("SELECT DISTINCT {$grant->placeColumn()} FROM {$this->peopleTable($grant)} WHERE login = ?", [$user->getUserIdentifier()], ['string']);
    }

    /** @return list<int> groupes dont les membres administrent ou gèrent quelque chose */
    public function powerfulGroups(): array
    {
        $tables = array_map(fn (Grant $grant): string => "SELECT idgroupes FROM {$this->groupsTable($grant)}", Grant::powers());

        return $this->integers(implode(' UNION ', $tables));
    }

    /** @return list<string> */
    private static function statusesOf(Grant $grant): array
    {
        return array_column($grant->statuses(), 'value');
    }

    private function peopleTable(Grant $grant): string
    {
        return $this->tables->name($grant->peopleTable());
    }

    private function groupsTable(Grant $grant): string
    {
        return $this->tables->name($grant->groupsTable());
    }

    /**
     * @param list<mixed>                                 $params
     * @param list<ArrayParameterType|'integer'|'string'> $types
     *
     * @return list<int>
     */
    private function integers(string $sql, array $params = [], array $types = []): array
    {
        return array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $this->connection->fetchFirstColumn($sql, $params, $types));
    }
}
