<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;
use App\Administration\OpensAdminPage;

/** Préférences que l'administrateur peut imposer à tous les comptes d'un coup. La valeur sert dans l'adresse de l'API. */
enum SyncedPreference: string implements OpensAdminPage
{
    case Theme = 'theme';
    case Locale = 'locale';
    case ListType = 'list-type';
    case Places = 'places';

    public function page(): AdminPage
    {
        return match ($this) {
            self::Theme, self::Locale => AdminPage::GeneralSettings,
            self::ListType, self::Places => AdminPage::BookingSettings,
        };
    }
}
