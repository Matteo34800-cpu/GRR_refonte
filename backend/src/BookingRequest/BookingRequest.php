<?php

declare(strict_types=1);

namespace App\BookingRequest;

use App\Booking\Booking;
use App\Booking\Editing\TimeRange;
use App\Resource\Room;
use App\User\User;
use Doctrine\ORM\Mapping as ORM;

/** Demande d'une personne qui ne peut pas réserver elle-même. Les textes sont gardés tels que saisis. */
#[ORM\Entity]
#[ORM\Table(name: 'demande_resa')]
class BookingRequest
{
    private const NAME_LENGTH = 100;
    private const PHONE_LENGTH = 20;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(name: 'date_demande')]
    private int $receivedAt;

    #[ORM\Column(name: 'statut')]
    private int $status;

    /** Vide pour une personne qui n'était pas connectée. */
    #[ORM\Column(length: 190)]
    private string $login;

    #[ORM\Column(name: 'nom', length: 100)]
    private string $lastName;

    #[ORM\Column(name: 'prenom', length: 100)]
    private string $firstName;

    #[ORM\Column(length: 255)]
    private string $email;

    #[ORM\Column(name: 'telephone', length: 20)]
    private string $phone;

    #[ORM\Column(name: 'sujet', type: 'text')]
    private string $subject;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'room_id', nullable: false)]
    private Room $room;

    #[ORM\Column(name: 'start_time')]
    private int $start;

    #[ORM\Column(name: 'end_time')]
    private int $end;

    #[ORM\Column(name: 'gestionnaire', length: 190)]
    private string $managerLogin = '';

    #[ORM\Column(name: 'date_traitement')]
    private int $decidedAt = 0;

    #[ORM\Column(name: 'motif', type: 'text')]
    private string $reason = '';

    #[ORM\Column(name: 'entry_id')]
    private int $bookingId = 0;

    public function __construct(?User $user, Requester $requester, string $subject, Room $room, TimeRange $range, \DateTimeInterface $now)
    {
        $this->status = RequestStatus::Pending->value;
        $this->receivedAt = $now->getTimestamp();
        $this->login = $user?->getUserIdentifier() ?? '';
        $this->lastName = mb_substr($requester->lastName, 0, self::NAME_LENGTH);
        $this->firstName = mb_substr($requester->firstName, 0, self::NAME_LENGTH);
        $this->email = $requester->email;
        $this->phone = mb_substr($requester->phone, 0, self::PHONE_LENGTH);
        $this->subject = $subject;
        $this->room = $room;
        $this->start = $range->start->getTimestamp();
        $this->end = $range->end->getTimestamp();
    }

    public function accept(User $manager, Booking $booking, \DateTimeInterface $now): void
    {
        $this->decide(RequestStatus::Accepted, $manager, $now);
        $this->bookingId = $booking->id();
    }

    public function refuse(User $manager, string $reason, \DateTimeInterface $now): void
    {
        $this->decide(RequestStatus::Refused, $manager, $now);
        $this->reason = $reason;
    }

    private function decide(RequestStatus $status, User $manager, \DateTimeInterface $now): void
    {
        $this->status = $status->value;
        $this->managerLogin = $manager->getUserIdentifier();
        $this->decidedAt = $now->getTimestamp();
    }

    public function id(): int
    {
        return $this->id;
    }

    public function isPending(): bool
    {
        return RequestStatus::Pending->value === $this->status;
    }

    public function receivedAt(): int
    {
        return $this->receivedAt;
    }

    public function login(): string
    {
        return $this->login;
    }

    public function requester(): Requester
    {
        return new Requester($this->lastName, $this->firstName, $this->email, $this->phone);
    }

    public function subject(): string
    {
        return $this->subject;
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

    public function reason(): string
    {
        return $this->reason;
    }

    /** Identifiant de la réservation créée, 0 s'il n'y en a pas. */
    public function bookingId(): int
    {
        return $this->bookingId;
    }
}
