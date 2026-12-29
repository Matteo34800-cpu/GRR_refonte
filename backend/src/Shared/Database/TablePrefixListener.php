<?php

declare(strict_types=1);

namespace App\Shared\Database;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\ManyToManyOwningSideMapping;

/** Ajoute le préfixe des tables aux entités, qui déclarent leurs tables sans préfixe. */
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
        foreach ($metadata->associationMappings as $association) {
            if ($association instanceof ManyToManyOwningSideMapping) {
                $association->joinTable->name = $this->tables->name($association->joinTable->name);
            }
        }
    }
}
