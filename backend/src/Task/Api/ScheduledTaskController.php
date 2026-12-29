<?php

declare(strict_types=1);

namespace App\Task\Api;

use App\Maintenance\Backup;
use App\Shared\Api\ApiProblem;
use App\Task\DailyTasks;
use App\Task\ScheduledPassword;
use App\Task\ScheduledTaskSettings;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
        $this->check(ScheduledTaskSettings::TASKS_PASSWORD, $request->query->getString('mdp'));
        $tasks->run();

        return new Response('Le script a été exécuté.', headers: ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    #[Route('/admin/admin_save_mysql.php', methods: ['GET'])]
    public function backUp(Request $request, Backup $backup): StreamedResponse
    {
        $this->check(ScheduledTaskSettings::BACKUP_PASSWORD, $request->query->getString('p_mdp'));

        return $backup->download();
    }

    private function check(string $setting, #[\SensitiveParameter] string $password): void
    {
        if (!$this->password->accepts($setting, $password)) {
            throw new ApiProblem(403, 'Le mot de passe fourni est invalide.');
        }
    }
}
