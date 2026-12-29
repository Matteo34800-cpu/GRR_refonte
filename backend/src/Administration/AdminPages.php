<?php

declare(strict_types=1);

namespace App\Administration;

use App\Access\UserAccess;
use App\Settings\Settings;

/** Pages de l'administration proposées sur ce serveur. */
final readonly class AdminPages
{
    /** @param list<string> $hidden pages que personne ne peut ouvrir */
    public function __construct(private Settings $settings, private array $hidden)
    {
    }

    public function isOpen(AdminPage $page, UserAccess $access): bool
    {
        return !\in_array($page->value, $this->hidden, true) && $page->isOpenTo($access, $this->settings);
    }

    /** @return list<AdminPage> */
    public function openTo(UserAccess $access): array
    {
        return array_values(array_filter(AdminPage::cases(), fn (AdminPage $page): bool => $this->isOpen($page, $access)));
    }
}
