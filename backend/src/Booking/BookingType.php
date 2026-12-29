<?php

declare(strict_types=1);

namespace App\Booking;

use App\Resource\Color;
use App\Shared\Text\StoredText;
use Doctrine\ORM\Mapping as ORM;

/** Type de réservation (cours, réunion…), qui donne sa couleur dans les plannings. */
#[ORM\Entity(repositoryClass: BookingTypeRepository::class)]
#[ORM\Table(name: 'type_area')]
class BookingType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(name: 'type_name', length: 30)]
    private string $name = '';

    #[ORM\Column(name: 'type_letter', length: 2)]
    private string $letter;

    #[ORM\Column(name: 'order_display')]
    private int $position = 0;

    #[ORM\Column(name: 'disponible', length: 1)]
    private string $minimumLevel = '2';

    #[ORM\Column(name: 'couleurhexa', length: 10)]
    private string $backgroundColor = '';

    #[ORM\Column(name: 'couleurtexte', length: 10)]
    private string $textColor = '';

    #[ORM\Column(name: 'couleuricone', length: 10)]
    private string $iconColor = '';

    public function __construct(BookingTypeDetails $details)
    {
        $this->configure($details);
    }

    public function configure(BookingTypeDetails $details): void
    {
        $this->name = StoredText::encode($details->name, 30);
        $this->letter = $details->letter;
        $this->position = $details->position;
        $this->minimumLevel = (string) $details->minimumLevel;
        $this->backgroundColor = $details->backgroundColor;
        $this->textColor = $details->textColor;
        $this->iconColor = $details->iconColor;
    }

    public function details(): BookingTypeDetails
    {
        return new BookingTypeDetails($this->name(), $this->letter, $this->position, $this->minimumLevel(), $this->backgroundColor, $this->textColor, $this->iconColor);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function name(): string
    {
        return StoredText::decode($this->name);
    }

    public function letter(): string
    {
        return $this->letter;
    }

    public function position(): int
    {
        return $this->position;
    }

    /** Niveau de droits à partir duquel ce type est proposé. */
    public function minimumLevel(): int
    {
        return (int) $this->minimumLevel;
    }

    public function color(): Color
    {
        return new Color($this->backgroundColor, $this->textColor, $this->iconColor);
    }
}
