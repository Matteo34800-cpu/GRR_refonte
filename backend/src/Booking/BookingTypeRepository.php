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

    /** @return list<BookingType> types que cette personne peut donner à une réservation du domaine */
    public function offeredTo(UserAccess $access, Area $area): array
    {
        return array_values(array_filter($this->usedIn($area), static fn (BookingType $type): bool => $access->highestLevel()->atLeast($type->minimumLevel())));
    }
}
