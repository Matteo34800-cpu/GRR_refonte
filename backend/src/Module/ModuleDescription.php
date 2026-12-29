<?php

declare(strict_types=1);

namespace App\Module;

/** Ce que l'administrateur voit d'un module avant de l'installer. */
final readonly class ModuleDescription
{
    public function __construct(public string $name, public string $summary, public string $version, public string $author = '', public string $licence = '')
    {
    }
}
