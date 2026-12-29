<?php

declare(strict_types=1);

namespace App\Booking;

use Doctrine\ORM\Mapping as ORM;

/** Fichier joint à une réservation. */
#[ORM\Entity]
#[ORM\Table(name: 'files')]
class Attachment
{
    private const NAME_LENGTH = 50;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(name: 'id_entry', nullable: true)]
    private ?int $bookingId;

    /** Nom du fichier sur le serveur, impossible à deviner. */
    #[ORM\Column(name: 'file_name', length: 50, nullable: true)]
    private ?string $storedName;

    #[ORM\Column(name: 'public_name', length: 50, nullable: true)]
    private ?string $name;

    public function __construct(Booking $booking, string $name, string $extension)
    {
        $this->bookingId = $booking->id();
        $this->storedName = $booking->id().bin2hex(random_bytes(12)).'.'.$extension;
        $this->name = mb_strlen($name) <= self::NAME_LENGTH
            ? $name
            : mb_substr($name, 0, self::NAME_LENGTH - \strlen($extension) - 1).'.'.$extension;
    }

    public function id(): int
    {
        return $this->id;
    }

    public function bookingId(): ?int
    {
        return $this->bookingId;
    }

    public function storedName(): string
    {
        return basename($this->storedName ?? '');
    }

    public function name(): string
    {
        return $this->name ?? '';
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->storedName(), \PATHINFO_EXTENSION));
    }
}
