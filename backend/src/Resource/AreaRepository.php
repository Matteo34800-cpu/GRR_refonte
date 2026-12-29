<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Database\Tables;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Area> */
class AreaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private readonly Tables $tables)
    {
        parent::__construct($registry, Area::class);
    }

    /** @return list<Area> dans l'ordre d'affichage, avec leur site */
    public function inDisplayOrder(): array
    {
        /** @var list<Area> $areas */
        $areas = $this->createQueryBuilder('area')
            ->leftJoin('area.sites', 'site')->addSelect('site')
            ->orderBy('area.position')->addOrderBy('area.name')
            ->getQuery()->getResult();

        return $areas;
    }

    /** Un domaine ouvert à tous n'a plus besoin de la liste de ceux qui y ont accès. */
    public function forgetMembers(Area $area): void
    {
        foreach (['j_user_area', 'j_group_area'] as $table) {
            $this->getEntityManager()->getConnection()->delete($this->tables->name($table), ['id_area' => $area->id()]);
        }
    }
}
