<?php

declare(strict_types=1);

namespace App\Installation;

enum InstallationState: string
{
    case Missing = 'missing';
    /** La connexion est configurée, mais la base ne répond pas. */
    case Unreachable = 'unreachable';
    case TablesMissing = 'tables_missing';
    case SettingsMissing = 'settings_missing';
    case Installed = 'installed';
}
