<?php

declare(strict_types=1);

namespace App\Account;

use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Resource\Site;
use App\Settings\Settings;
use Doctrine\ORM\EntityManagerInterface;

/** Tous les sites, domaines et ressources, pour choisir celui que montre d'abord le planning. */
final readonly class PlaceChoices
{
    public function __construct(private AreaRepository $areas, private RoomRepository $rooms, private EntityManagerInterface $entityManager, private Settings $settings)
    {
    }

    /** @return array{sites: list<array{id: int, name: string}>|null, areas: list<array<string, mixed>>} */
    public function all(): array
    {
        $named = static fn (Site|Area|Room $place): array => ['id' => $place->id(), 'name' => $place->name()];

        return [
            // Null sans le module multisite
            'sites' => $this->settings->bool('module_multisite') ? array_map($named, $this->entityManager->getRepository(Site::class)->findBy([], ['id' => 'ASC'])) : null,
            'areas' => array_map(fn (Area $area): array => [
                ...$named($area),
                'isRestricted' => $area->isRestricted(),
                'site' => $area->site()?->id(),
                'rooms' => array_map($named, $this->rooms->ofArea($area)),
            ], $this->areas->inDisplayOrder()),
        ];
    }
}
