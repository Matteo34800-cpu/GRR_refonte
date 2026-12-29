<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Text\StoredText;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Room> */
class RoomRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Room::class);
    }

    public function named(string $name): ?Room
    {
        return $this->findOneBy(['name' => StoredText::encode($name)]);
    }

    /** @return list<Room> dans l'ordre d'affichage */
    public function ofArea(Area $area): array
    {
        return $this->findBy(['area' => $area], ['position' => 'ASC', 'name' => 'ASC']);
    }
}
