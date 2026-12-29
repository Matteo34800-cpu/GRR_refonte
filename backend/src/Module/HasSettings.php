<?php

declare(strict_types=1);

namespace App\Module;

/** Le module a sa page de réglages. Il relit leur valeur avec ModuleSettings. */
interface HasSettings extends Module
{
    /** @return non-empty-array<string, ModuleField> par nom */
    public function settings(): array;
}
