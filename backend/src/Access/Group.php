<?php

declare(strict_types=1);

namespace App\Access;

use App\Shared\Text\StoredText;
use Doctrine\ORM\Mapping as ORM;

/** Groupe d'utilisateurs : un droit donné au groupe vaut pour chacun de ses membres. */
#[ORM\Entity(repositoryClass: GroupRepository::class)]
#[ORM\Table(name: 'groupes')]
class Group
{
    public const NAME_LENGTH = 120;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idgroupes')]
    private int $id;

    #[ORM\Column(name: 'nom', length: self::NAME_LENGTH)]
    private string $name;

    #[ORM\Column(type: 'text')]
    private string $description;

    /** Un groupe archivé garde ses droits, mais n'est plus proposé. */
    #[ORM\Column(name: 'archive')]
    private bool $isArchived;

    public function __construct(string $name, string $description, bool $isArchived)
    {
        $this->configure($name, $description, $isArchived);
    }

    public function configure(string $name, string $description, bool $isArchived): void
    {
        $this->name = StoredText::encode($name, self::NAME_LENGTH);
        $this->description = StoredText::encode($description);
        $this->isArchived = $isArchived;
    }

    public function id(): int
    {
        return $this->id;
    }

    public function name(): string
    {
        return StoredText::decode($this->name);
    }

    public function description(): string
    {
        return StoredText::decode($this->description);
    }

    public function isArchived(): bool
    {
        return $this->isArchived;
    }
}
