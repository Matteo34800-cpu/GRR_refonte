<?php

declare(strict_types=1);

namespace App\Shared\Database;

/** Donne le nom réel des tables, dont le préfixe est choisi à l'installation de GRR. */
final readonly class Tables
{
    public function __construct(private string $tablePrefix)
    {
    }

    public function name(string $table): string
    {
        return $this->tablePrefix.'_'.$table;
    }
}
