<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Settings\Settings;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;

/** Remplace la préférence de tous les comptes par celle du site. */
final readonly class SitePreferences
{
    public function __construct(private Settings $settings, private Connection $connection, private Tables $tables)
    {
    }

    public function impose(SyncedPreference $preference): void
    {
        $values = match ($preference) {
            // Vide : le choix de l'administrateur
            SyncedPreference::Theme => ['default_style' => ''],
            SyncedPreference::Locale => ['default_language' => $this->settings->string('default_language')],
            SyncedPreference::ListType => ['default_list_type' => $this->settings->string('area_list_format')],
            SyncedPreference::Places => [
                'default_site' => $this->settings->int('default_site', -1),
                'default_area' => $this->settings->int('default_area', -1),
                'default_room' => $this->settings->int('default_room', -1),
            ],
        };
        $assignments = implode(', ', array_map(static fn (string $column): string => "$column = ?", array_keys($values)));
        $this->connection->executeStatement("UPDATE {$this->tables->name('utilisateurs')} SET $assignments", array_values($values));
    }
}
