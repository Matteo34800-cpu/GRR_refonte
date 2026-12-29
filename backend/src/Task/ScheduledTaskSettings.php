<?php

declare(strict_types=1);

namespace App\Task;

/** Noms des réglages des tâches lancées par le planificateur du serveur. */
final readonly class ScheduledTaskSettings
{
    /** Faux : la première connexion de la journée lance les tâches. */
    public const IS_SCHEDULED = 'verif_reservation_auto';
    public const TASKS_PASSWORD = 'motdepasse_verif_auto_grr';
    public const BACKUP_PASSWORD = 'motdepasse_backup';
}
