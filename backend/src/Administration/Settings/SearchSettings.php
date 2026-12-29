<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;

/** Recherche, rapports et statistiques. */
final readonly class SearchSettings extends SettingsForm
{
    public function page(): AdminPage
    {
        return AdminPage::SearchSettings;
    }

    protected function fields(): array
    {
        return [
            'allow_search_level' => Field::choice([0, 1, 2, 6], 1),
            'default_report_days' => Field::number(min: 0, default: 30),
        ];
    }
}
