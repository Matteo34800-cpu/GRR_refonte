<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Text\StoredText;
use Doctrine\ORM\Mapping as ORM;

/** Regroupe des domaines. N'est utilisé que si le module multisite est activé. */
#[ORM\Entity]
#[ORM\Table(name: 'site')]
class Site
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(name: 'sitename', length: 50)]
    private string $name = '';

    #[ORM\Column(length: 1, nullable: true)]
    private ?string $access = 'a';

    public function id(): int
    {
        return $this->id;
    }

    public function name(): string
    {
        return StoredText::decode($this->name);
    }

    public function isRestricted(): bool
    {
        return 'r' === $this->access;
    }
}
