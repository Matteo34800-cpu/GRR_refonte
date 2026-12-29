<?php

declare(strict_types=1);

namespace App\Task;

use App\Settings\Settings;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/** Sans planificateur sur le serveur, c'est la première connexion de la journée qui déclenche les tâches, une fois la réponse envoyée. */
final class DailyTasksOnLogin
{
    private bool $isDue = false;

    public function __construct(private readonly DailyTasks $tasks, private readonly Settings $settings)
    {
    }

    #[AsEventListener]
    public function onLogin(LoginSuccessEvent $event): void
    {
        $this->isDue = !$this->settings->bool(ScheduledTaskSettings::IS_SCHEDULED);
    }

    #[AsEventListener]
    public function onTerminate(TerminateEvent $event): void
    {
        if ($this->isDue) {
            $this->isDue = false;
            $this->tasks->run();
        }
    }
}
