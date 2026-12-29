<?php

declare(strict_types=1);

namespace App\Account\Api\Administration;

use App\Access\Group;
use App\Access\GroupRepository;
use App\Account\Accounts;
use App\Account\PlaceChoices;
use App\Authentication\PasswordPolicy;
use App\Settings\Theme;
use App\User\User;

/** Listes proposées dans le formulaire d'un compte. */
final readonly class FormChoices
{
    public function __construct(private GroupRepository $groups, private PlaceChoices $places, private PasswordPolicy $passwords)
    {
    }

    /**
     * @param list<int> $currentGroups toujours proposés, même archivés
     *
     * @return array<string, mixed>
     */
    public function all(User $manager, array $currentGroups = []): array
    {
        return [
            'groups' => array_values(array_map(static fn (Group $group): array => ['id' => $group->id(), 'name' => $group->name()], array_filter(
                $this->groups->byName(),
                static fn (Group $group): bool => !$group->isArchived() || \in_array($group->id(), $currentGroups, true),
            ))),
            'statuses' => Accounts::statusesGivenBy($manager),
            'themes' => Theme::choices(),
            'passwordRules' => $this->passwords->rules(),
            ...$this->places->all(),
        ];
    }
}
