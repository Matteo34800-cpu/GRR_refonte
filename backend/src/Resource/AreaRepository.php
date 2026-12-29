<?php

declare(strict_types=1);

namespace App\Resource;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Area> */
class AreaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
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
}
