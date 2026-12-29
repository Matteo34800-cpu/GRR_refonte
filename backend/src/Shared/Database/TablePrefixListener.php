<?php

declare(strict_types=1);

namespace App\Shared\Database;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;

/** Ajoute le préfixe des tables aux entités, qui déclarent leur table sans préfixe. */
#[AsDoctrineListener(Events::loadClassMetadata)]
final readonly class TablePrefixListener
{
    public function __construct(private Tables $tables)
    {
    }

    public function loadClassMetadata(LoadClassMetadataEventArgs $event): void
    {
        $metadata = $event->getClassMetadata();
        $metadata->setPrimaryTable(['name' => $this->tables->name($metadata->getTableName())]);
    }
}
