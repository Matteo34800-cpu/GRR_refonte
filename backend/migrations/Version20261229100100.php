<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Upgrade\LegacyMigration;

final class Version20261229100100 extends LegacyMigration
{
    public function getDescription(): string
    {
        return 'Ancienne base : même structure qu\'une installation neuve';
    }

    protected function upgrade(int $version): void
    {
        foreach ($this->alignment->statements() as $statement) {
            $this->addSql($statement);
        }
    }
}
