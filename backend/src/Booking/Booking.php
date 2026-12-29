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
    private const CONFIRMED = -1;
    private const ISOLATED = 0;
    private const IN_SERIES = 1;
    /** Réservation d'une série, modifiée ensuite à part. */
    private const CHANGED_IN_SERIES = 2;
    private const TITLE_LENGTH = 80;
    private const EXTERNAL_BENEFICIARY_LENGTH = 200;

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

    #[ORM\Column(name: 'entry_type')]
    private int $seriesLink = self::ISOLATED;

    #[ORM\Column(name: 'jours')]
    private int $cycleDay = 0;

    #[ORM\Column(name: 'timestamp', insertable: false, updatable: false, generated: 'ALWAYS')]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(name: 'supprimer')]
    private bool $deleted = false;

    public function __construct(Room $room, \DateTimeInterface $start, \DateTimeInterface $end, string $creatorLogin = '')
    {
        $this->move($room, $start, $end);
        $this->creator = $creatorLogin;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function move(Room $room, \DateTimeInterface $start, \DateTimeInterface $end): void
    {
        $this->room = $room;
        $this->start = $start->getTimestamp();
        $this->end = $end->getTimestamp();
    }

    public function describe(BookingContent $content): void
    {
        $this->title = StoredText::encode($content->title, self::TITLE_LENGTH);
        $this->description = StoredText::encode($content->description);
        $this->typeLetter = $content->typeLetter;
        $this->beneficiary = $content->beneficiary;
        $this->externalBeneficiary = '' === $content->externalName ? '' : StoredText::encode(
            str_replace('|', '', $content->externalName).'|'.$content->externalEmail,
            self::EXTERNAL_BENEFICIARY_LENGTH,
        );
        $this->customFieldValues = self::joinCustomFields($content->customFields);
        $this->maxParticipants = $content->maxParticipants;
        $this->keyGiven = (int) $content->isKeyGiven;
        $this->mailReceived = (int) $content->isMailReceived;
        $this->confirmBefore = $content->confirmBefore?->getTimestamp() ?? self::CONFIRMED;
        if ($content->isBorrowed !== $this->isBorrowed()) {
            $this->lend($content->isBorrowed ? Borrowing::Borrowed : Borrowing::Returned);
        }
    }

    /** À appeler quand la réservation est modifiée seule : elle peut alors différer du reste de sa série. */
    public function changeAlone(): void
    {
        $this->seriesLink = 0 === $this->seriesId ? self::ISOLATED : self::CHANGED_IN_SERIES;
    }

    public function joinSeries(BookingSeries $series, int $cycleDay): void
    {
        $this->seriesLink = self::IN_SERIES;
        $this->seriesId = $series->id();
        $this->cycleDay = $cycleDay;
    }

    public function lend(Borrowing $borrowing): void
    {
        $this->borrowing = $borrowing->value;
    }

    public function giveKey(bool $isGiven): void
    {
        $this->keyGiven = (int) $isGiven;
    }

    public function receiveMail(bool $isReceived): void
    {
        $this->mailReceived = (int) $isReceived;
    }

    public function moderate(ModerationState $state): void
    {
        $this->moderation = $state->value;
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
        return StoredText::decode(explode('|', $this->externalBeneficiary)[1] ?? '');
    }

    public function isCreatedBy(?User $user): bool
    {
        return null !== $user && strtoupper($this->creator) === $user->getUserIdentifier();
    }

    public function isFor(?User $user): bool
    {
        return null !== $user && strtoupper($this->beneficiary) === $user->getUserIdentifier();
    }

    public function borrowing(): Borrowing
    {
        return Borrowing::tryFrom($this->borrowing) ?? Borrowing::Returned;
    }

    public function isBorrowed(): bool
    {
        return Borrowing::Returned !== $this->borrowing();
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

    /** @param array<int, string> $values */
    private static function joinCustomFields(array $values): string
    {
        $joined = '';
        foreach ($values as $fieldId => $value) {
            $joined .= \sprintf('@%1$d@%2$s@/%1$d@', $fieldId, urlencode(StoredText::encode($value)));
        }

        return $joined;
    }
}
