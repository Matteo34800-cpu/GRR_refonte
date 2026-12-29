<?php

declare(strict_types=1);

namespace App\Booking;

use App\Resource\Room;
use App\Shared\Text\StoredText;
use App\User\User;
use Doctrine\ORM\Mapping as ORM;

/** Réservation d'une ressource. Les dates sont enregistrées en secondes depuis 1970. */
#[ORM\Entity(repositoryClass: BookingRepository::class)]
#[ORM\Table(name: 'entry')]
class Booking
{
    private const BORROWED = 'y';
    private const LATE = 'e';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'room_id', nullable: false)]
    private Room $room;

    #[ORM\Column(name: 'start_time')]
    private int $start;

    #[ORM\Column(name: 'end_time')]
    private int $end;

    #[ORM\Column(name: 'name', length: 80)]
    private string $title = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'type', length: 2)]
    private string $typeLetter = 'A';

    #[ORM\Column(name: 'create_by', length: 190)]
    private string $creator = '';

    #[ORM\Column(name: 'beneficiaire', length: 190)]
    private string $beneficiary = '';

    #[ORM\Column(name: 'beneficiaire_ext', length: 200)]
    private string $externalBeneficiary = '';

    #[ORM\Column(name: 'statut_entry', length: 1)]
    private string $borrowing = '-';

    #[ORM\Column(name: 'option_reservation')]
    private int $confirmBefore = 0;

    #[ORM\Column(name: 'overload_desc', type: 'text', nullable: true)]
    private ?string $customFieldValues = null;

    #[ORM\Column(name: 'moderate', nullable: true)]
    private ?int $moderation = 0;

    #[ORM\Column(name: 'clef')]
    private int $keyGiven = 0;

    #[ORM\Column(name: 'courrier')]
    private int $mailReceived = 0;

    #[ORM\Column(name: 'nbparticipantmax')]
    private int $maxParticipants = 0;

    /** 0 : réservation isolée. */
    #[ORM\Column(name: 'repeat_id')]
    private int $seriesId = 0;

    #[ORM\Column(name: 'jours')]
    private int $cycleDay = 0;

    #[ORM\Column(name: 'timestamp', insertable: false, updatable: false, generated: 'ALWAYS')]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(name: 'supprimer')]
    private bool $deleted = false;

    public function __construct(Room $room, \DateTimeInterface $start, \DateTimeInterface $end)
    {
        $this->room = $room;
        $this->start = $start->getTimestamp();
        $this->end = $end->getTimestamp();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function id(): int
    {
        return $this->id;
    }

    public function room(): Room
    {
        return $this->room;
    }

    public function start(): int
    {
        return $this->start;
    }

    public function end(): int
    {
        return $this->end;
    }

    public function title(): string
    {
        return StoredText::decode($this->title);
    }

    public function description(): string
    {
        return StoredText::decode($this->description);
    }

    public function typeLetter(): string
    {
        return $this->typeLetter;
    }

    public function creatorLogin(): string
    {
        return $this->creator;
    }

    /** Vide si le bénéficiaire n'a pas de compte. */
    public function beneficiaryLogin(): string
    {
        return $this->beneficiary;
    }

    /** Nom d'un bénéficiaire sans compte, enregistré sous la forme « nom|adresse mail ». */
    public function externalBeneficiaryName(): string
    {
        return StoredText::decode(explode('|', $this->externalBeneficiary)[0]);
    }

    public function externalBeneficiaryEmail(): string
    {
        return explode('|', $this->externalBeneficiary)[1] ?? '';
    }

    public function isCreatedBy(?User $user): bool
    {
        return null !== $user && strtoupper($this->creator) === $user->getUserIdentifier();
    }

    public function isFor(?User $user): bool
    {
        return null !== $user && strtoupper($this->beneficiary) === $user->getUserIdentifier();
    }

    public function isBorrowed(): bool
    {
        return \in_array($this->borrowing, [self::BORROWED, self::LATE], true);
    }

    /** Date limite de confirmation d'une réservation posée « sous réserve ». */
    public function confirmBefore(): ?int
    {
        return $this->confirmBefore > 0 && $this->room->confirmationDays() > 0 ? $this->confirmBefore : null;
    }

    public function awaitsModeration(): bool
    {
        return ModerationState::Pending === $this->moderation();
    }

    public function isKeyGiven(): bool
    {
        return 1 === $this->keyGiven;
    }

    public function isMailReceived(): bool
    {
        return 1 === $this->mailReceived;
    }

    public function seriesId(): ?int
    {
        return $this->seriesId ?: null;
    }

    public function cycleDay(): int
    {
        return $this->cycleDay;
    }

    public function updatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** 0 : la réservation n'accepte pas de participants. */
    public function maxParticipants(): int
    {
        return $this->maxParticipants;
    }

    public function moderation(): ModerationState
    {
        return ModerationState::tryFrom($this->moderation ?? 0) ?? ModerationState::None;
    }

    /** L'ancienne version garde les réservations supprimées, pour leur historique. */
    public function delete(): void
    {
        $this->deleted = true;
    }

    public function isDeleted(): bool
    {
        return $this->deleted;
    }

    /** Valeur d'un champ additionnel : elles sont toutes enregistrées dans un même texte, « @id@valeur@/id@ ». */
    public function customFieldValue(int $fieldId): string
    {
        $pattern = \sprintf('~@%1$d@(.*)@/%1$d@~s', $fieldId);

        return preg_match($pattern, $this->customFieldValues ?? '', $match) ? StoredText::decode(urldecode($match[1])) : '';
    }
}
