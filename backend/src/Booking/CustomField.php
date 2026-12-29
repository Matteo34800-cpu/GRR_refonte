<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Text\StoredText;
use Doctrine\ORM\Mapping as ORM;

/** Champ ajouté par l'administrateur aux réservations d'un domaine. */
#[ORM\Entity]
#[ORM\Table(name: 'overload')]
class CustomField
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(name: 'id_area')]
    private int $areaId;

    #[ORM\Column(name: 'fieldname', length: 55)]
    private string $name;

    #[ORM\Column(name: 'affichage', length: 1)]
    private string $shownInPlanning = 'n';

    #[ORM\Column(name: 'confidentiel', length: 1)]
    private string $confidential = 'n';

    public function __construct(int $areaId, string $name)
    {
        $this->areaId = $areaId;
        $this->name = StoredText::encode($name);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function areaId(): int
    {
        return $this->areaId;
    }

    public function name(): string
    {
        return StoredText::decode($this->name);
    }

    public function isShownInPlanning(): bool
    {
        return 'y' === $this->shownInPlanning;
    }

    /** Visible des seuls administrateurs du domaine. */
    public function isConfidential(): bool
    {
        return 'y' === $this->confidential;
    }
}
