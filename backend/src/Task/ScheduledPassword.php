<?php

declare(strict_types=1);

namespace App\Task;

use App\Settings\Settings;
use App\Shared\Text\StoredText;

/** Mots de passe qui permettent à un planificateur de tâches de lancer un travail par son adresse. Seule leur empreinte est gardée. */
final readonly class ScheduledPassword
{
    public function __construct(private Settings $settings)
    {
    }

    public static function hash(#[\SensitiveParameter] string $password): string
    {
        return '' === $password ? '' : password_hash($password, \PASSWORD_DEFAULT);
    }

    /** Sans mot de passe enregistré, tout est refusé. */
    public function accepts(string $setting, #[\SensitiveParameter] string $password): bool
    {
        $stored = $this->settings->string($setting);
        if ('' === $stored || '' === $password) {
            return false;
        }
        if (null !== password_get_info($stored)['algo']) {
            return password_verify($password, $stored);
        }
        // Les anciennes versions l'enregistraient en clair : remplacé à la première utilisation
        if (!hash_equals(StoredText::decode($stored), $password)) {
            return false;
        }
        $this->settings->write($setting, self::hash($password));

        return true;
    }
}
