<?php

declare(strict_types=1);

namespace App\Task;

use App\Module\Module;
use App\Module\Modules;
use App\Settings\Settings;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class DailyTasks
{
    /** @param iterable<DailyTask> $tasks */
    public function __construct(#[AutowireIterator(DailyTask::class)] private iterable $tasks, private Modules $modules, private Settings $settings, private ClockInterface $clock, private LoggerInterface $logger)
    {
    }

    /**
     * Une tâche qui échoue n'empêche pas les suivantes.
     *
     * @return list<string> ce qui a été fait
     */
    public function run(): array
    {
        $now = $this->clock->now()->setTimezone($this->settings->timezone());
        $done = [];
        foreach ($this->tasks as $task) {
            if ($task instanceof Module && !$this->modules->isActive($task)) {
                continue;
            }
            try {
                $done[] = $task->run($now);
            } catch (\Throwable $error) {
                $this->logger->error('Tâche automatique en échec.', ['task' => $task::class, 'exception' => $error]);
            }
        }

        return array_values(array_filter($done));
    }
}
