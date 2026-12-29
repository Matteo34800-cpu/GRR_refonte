<?php

declare(strict_types=1);

namespace App\Access;

use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use App\User\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Group> */
class GroupRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private readonly Tables $tables, private readonly Grants $grants)
    {
        parent::__construct($registry, Group::class);
    }

    /** @return list<Group> */
    public function byName(): array
    {
        return $this->findBy([], ['name' => 'ASC']);
    }

    public function named(string $name): ?Group
    {
        return $this->findOneBy(['name' => StoredText::encode($name, Group::NAME_LENGTH)]);
    }

    /** @return array<int, int> nombre de membres par groupe */
    public function memberCounts(): array
    {
        $rows = $this->getEntityManager()->getConnection()->fetchAllKeyValue("SELECT idgroupes, COUNT(*) FROM {$this->membersTable()} GROUP BY idgroupes");

        return array_map(static fn (mixed $count): int => is_numeric($count) ? (int) $count : 0, $rows);
    }

    /** @return list<string> identifiants, en majuscules */
    public function members(Group $group): array
    {
        /** @var list<string> $logins */
        $logins = $this->getEntityManager()->getConnection()->fetchFirstColumn("SELECT UPPER(login) FROM {$this->membersTable()} WHERE idgroupes = ?", [$group->id()]);

        return $logins;
    }

    /** @param list<string> $logins */
    public function changeMembers(Group $group, array $logins): void
    {
        $this->getEntityManager()->wrapInTransaction(function () use ($group, $logins): void {
            $connection = $this->getEntityManager()->getConnection();
            $connection->delete($this->membersTable(), ['idgroupes' => $group->id()]);
            foreach ($logins as $login) {
                $connection->insert($this->membersTable(), ['idgroupes' => $group->id(), 'login' => $login]);
            }
            $this->grants->syncGroup($group->id());
        });
    }

    /** @return list<int> */
    public function idsOf(User $user): array
    {
        $ids = $this->getEntityManager()->getConnection()->fetchFirstColumn("SELECT idgroupes FROM {$this->membersTable()} WHERE login = ?", [$user->getUserIdentifier()]);

        return array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $ids);
    }

    /**
     * Change les groupes d'une personne et recalcule ses droits, à refaire aussi quand son statut change.
     *
     * @param list<int> $ids
     */
    public function changeGroupsOf(User $user, array $ids): void
    {
        $this->getEntityManager()->wrapInTransaction(function () use ($user, $ids): void {
            $connection = $this->getEntityManager()->getConnection();
            $affected = array_unique([...$this->idsOf($user), ...$ids]);
            $connection->delete($this->membersTable(), ['login' => $user->getUserIdentifier()]);
            foreach ($ids as $id) {
                $connection->insert($this->membersTable(), ['idgroupes' => $id, 'login' => $user->getUserIdentifier()]);
            }
            foreach ($affected as $id) {
                $this->grants->syncGroup($id);
            }
        });
    }

    public function remove(Group $group): void
    {
        $this->getEntityManager()->wrapInTransaction(function () use ($group): void {
            $this->getEntityManager()->getConnection()->delete($this->membersTable(), ['idgroupes' => $group->id()]);
            $this->grants->forgetGroup($group->id());
            $this->getEntityManager()->remove($group);
        });
    }

    private function membersTable(): string
    {
        return $this->tables->name('utilisateurs_groupes');
    }
}
