<?php

declare(strict_types=1);

namespace App\Module;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Fonctionnalité ajoutée sans toucher au code de GRR : une classe dans « modules/<Nom>/ », de l'espace de noms « Modules\<Nom> ».
 * Elle choisit où elle intervient en implémentant aussi ShowsContent, ObservesBookings, HasSettings ou App\Task\DailyTask.
 * Tant que l'administrateur ne l'a pas activée, rien n'est appelé. Voir docs/refonte/modules.md.
 */
#[AutoconfigureTag]
interface Module
{
    /** Nom unique, sans espace, qui l'identifie dans la base et les adresses. */
    public function id(): string;

    public function description(): ModuleDescription;
}
