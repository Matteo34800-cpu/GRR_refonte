<?php

declare(strict_types=1);

namespace App\Booking;

use App\Access\UserAccess;
use App\Resource\Area;
use App\Shared\Database\Tables;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<BookingType> */
class BookingTypeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private readonly Tables $tables)
    {
        parent::__construct($registry, BookingType::class);
    }

    /** @return array<string, BookingType> par lettre, dans l'ordre d'affichage */
    public function byLetter(): array
    {
        $types = [];
        foreach ($this->findBy([], ['position' => 'ASC']) as $type) {
            $types[$type->letter()] = $type;
        }

        return $types;
    }

    /** @return list<BookingType> types proposés dans un domaine : la table de liaison liste ceux qui y sont exclus */
    public function usedIn(Area $area): array
    {
        $excluded = $this->getEntityManager()->getConnection()->fetchFirstColumn(
            \sprintf('SELECT id_type FROM %s WHERE id_area = ?', $this->tables->name('j_type_area')),
            [$area->id()],
        );

        return array_values(array_filter($this->byLetter(), static fn (BookingType $type): bool => !\in_array($type->id(), $excluded, false)));
    }

    /** @param list<int> $ids types proposés dans le domaine ; les autres en sont exclus */
    public function useIn(Area $area, array $ids): void
    {
        $connection = $this->getEntityManager()->getConnection();
        $connection->delete($this->tables->name('j_type_area'), ['id_area' => $area->id()]);
        foreach ($this->byLetter() as $type) {
            if (!\in_array($type->id(), $ids, true)) {
                $connection->insert($this->tables->name('j_type_area'), ['id_area' => $area->id(), 'id_type' => $type->id()]);
            }
        }
    }

    /** @return list<string> lettres de réservations dont le type n'existe plus ; vide pour une réservation sans type */
    public function missingLetters(): array
    {
        /** @var list<string> $letters */
        $letters = $this->getEntityManager()->getConnection()->fetchFirstColumn(\sprintf(
            "SELECT DISTINCT COALESCE(entry.type, '') FROM %s entry LEFT JOIN %s type ON type.type_letter = entry.type WHERE type.id IS NULL ORDER BY 1",
            $this->tables->name('entry'),
            $this->tables->name('type_area'),
        ));

        return $letters;
    }

    /** Une réservation supprimée compte aussi : elle reste dans l'historique. */
    public function isUsed(BookingType $type): bool
    {
        foreach (['entry', 'repeat'] as $table) {
            if (false !== $this->getEntityManager()->getConnection()->fetchOne("SELECT 1 FROM {$this->tables->name($table)} WHERE type = ? LIMIT 1", [$type->letter()])) {
                return true;
            }
        }

        return false;
    }

    /** Donne le second type aux réservations du premier. */
    public function replace(string $letter, string $newLetter): void
    {
        foreach (['entry', 'entry_moderate', 'repeat'] as $table) {
            $this->getEntityManager()->getConnection()->update($this->tables->name($table), ['type' => $newLetter], ['type' => $letter]);
        }
    }

    public function remove(BookingType $type): void
    {
        $this->getEntityManager()->getConnection()->delete($this->tables->name('j_type_area'), ['id_type' => $type->id()]);
        $this->getEntityManager()->createQuery('UPDATE '.Area::class.' area SET area.defaultBookingType = -1 WHERE area.defaultBookingType = :id')->execute(['id' => $type->id()]);
        $this->getEntityManager()->remove($type);
        $this->getEntityManager()->flush();
    }

    /** @return list<BookingType> types que cette personne peut donner à une réservation du domaine */
    public function offeredTo(UserAccess $access, Area $area): array
    {
        return array_values(array_filter($this->usedIn($area), static fn (BookingType $type): bool => $access->highestLevel()->atLeast($type->minimumLevel())));
    }
}
