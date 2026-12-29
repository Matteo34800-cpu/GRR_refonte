<?php

declare(strict_types=1);

namespace App\Task\Api;

use App\Maintenance\Backup;
use App\Task\DailyTasks;
use App\Task\ScheduledPassword;
use App\Task\ScheduledTaskSettings;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Adresses de l'ancienne version, déjà enregistrées dans les planificateurs de tâches. Un mot de passe y remplace la connexion. */
final readonly class ScheduledTaskController
{
    public function __construct(private ScheduledPassword $password)
    {
    }

    #[Route('/verif_auto_grr.php', methods: ['GET'])]
    public function runTasks(Request $request, DailyTasks $tasks): Response
    {
        if (!$this->password->accepts(ScheduledTaskSettings::TASKS_PASSWORD, $request->query->getString('mdp'))) {
            return self::refused();
        }
        $tasks->run();

        return self::text('Le script a été exécuté.');
    }

    #[Route('/admin/admin_save_mysql.php', methods: ['GET'])]
    public function backUp(Request $request, Backup $backup): Response
    {
        if (!$this->password->accepts(ScheduledTaskSettings::BACKUP_PASSWORD, $request->query->getString('p_mdp'))) {
            return self::refused();
        }

        return $backup->download();
    }

    private static function refused(): Response
    {
        return self::text('Le mot de passe fourni est invalide.', Response::HTTP_FORBIDDEN);
    }

    private static function text(string $message, int $status = Response::HTTP_OK): Response
    {
        return new Response($message, $status, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
