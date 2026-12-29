<?php

declare(strict_types=1);

namespace App\Account\Api\Administration;

use App\Access\Group;
use App\Access\GroupRepository;
use App\Account\Accounts;
use App\Authentication\PasswordPolicy;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Resource\Site;
use App\Settings\Settings;
use App\Settings\Theme;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;

/** Listes proposées dans le formulaire d'un compte. */
final readonly class FormChoices
{
    public function __construct(
        private GroupRepository $groups,
        private AreaRepository $areas,
        private RoomRepository $rooms,
        private EntityManagerInterface $entityManager,
        private PasswordPolicy $passwords,
        private Settings $settings,
    ) {
    }

    /**
     * @param list<int> $currentGroups toujours proposés, même archivés
     *
     * @return array<string, mixed>
     */
    public function all(User $manager, array $currentGroups = []): array
    {
        $named = static fn (Site|Area|Room|Group $item): array => ['id' => $item->id(), 'name' => $item->name()];

        return [
            'groups' => array_values(array_map($named, array_filter(
                $this->groups->byName(),
                static fn (Group $group): bool => !$group->isArchived() || \in_array($group->id(), $currentGroups, true),
            ))),
            'statuses' => Accounts::statusesGivenBy($manager),
            'themes' => Theme::choices(),
            'passwordRules' => $this->passwords->rules(),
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
