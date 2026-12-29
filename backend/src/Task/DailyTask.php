<?php

declare(strict_types=1);

namespace App\Task;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/** Travail à faire de temps en temps sans que personne ne le demande. Pour en ajouter un, il suffit d'une nouvelle classe. */
#[AutoconfigureTag]
interface DailyTask
{
    /**
     * Appelé plusieurs fois par jour : à la tâche de se souvenir si elle a déjà été faite.
     *
     * @return ?string ce qui a été fait, ou nul s'il n'y avait rien à faire
     */
    public function run(\DateTimeImmutable $now): ?string;
}
