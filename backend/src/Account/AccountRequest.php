<?php

declare(strict_types=1);

namespace App\Account;

use App\Shared\Text\StoredText;
use Doctrine\ORM\Mapping as ORM;

/** Demande de création de compte, faite depuis la page de connexion. */
#[ORM\Entity]
#[ORM\Table(name: 'utilisateurs_demandes')]
class AccountRequest
{
    public const PENDING = 0;
    private const ACCEPTED = 1;
    private const REFUSED = 2;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idutilisateursdemandes', type: 'bigint')]
    private int $id;

    #[ORM\Column(name: 'nom', length: 30)]
    private string $lastName;

    #[ORM\Column(name: 'prenom', length: 30)]
    private string $firstName;

    #[ORM\Column(length: 100)]
    private string $email;

    #[ORM\Column(name: 'telephone', length: 20)]
    private string $phone;

    #[ORM\Column(name: 'mdp', length: 184)]
    private string $passwordHash;

    #[ORM\Column(name: 'commentaire', type: 'text')]
    private string $comment;

    #[ORM\Column(name: 'datedemande', type: 'date_immutable')]
    private \DateTimeImmutable $receivedOn;

    #[ORM\Column(name: 'etat', type: 'smallint')]
    private int $status = self::PENDING;

    #[ORM\Column(name: 'gestionnaire', length: 40)]
    private string $managerLogin = '';

    #[ORM\Column(name: 'datechoix', type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $decidedOn = null;

    public function __construct(string $lastName, string $firstName, string $email, string $phone, string $comment, #[\SensitiveParameter] string $passwordHash, \DateTimeImmutable $receivedOn)
    {
        $this->lastName = StoredText::encode($lastName, 30);
        $this->firstName = StoredText::encode($firstName, 30);
        $this->email = StoredText::encode($email, 100);
        $this->phone = StoredText::encode($phone, 20);
        $this->comment = StoredText::encode($comment);
        $this->passwordHash = $passwordHash;
        $this->receivedOn = $receivedOn;
    }

    public function id(): int
    {
        return $this->id;
    }

    public function lastName(): string
    {
        return StoredText::decode($this->lastName);
    }

    public function firstName(): string
    {
        return StoredText::decode($this->firstName);
    }

    public function email(): string
    {
        return StoredText::decode($this->email);
    }

    public function phone(): string
    {
        return StoredText::decode($this->phone);
    }

    public function comment(): string
    {
        return StoredText::decode($this->comment);
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function receivedOn(): \DateTimeImmutable
    {
        return $this->receivedOn;
    }

    public function isPending(): bool
    {
        return self::PENDING === $this->status;
    }

    public function decide(bool $isAccepted, string $managerLogin, \DateTimeImmutable $decidedOn): void
    {
        $this->status = $isAccepted ? self::ACCEPTED : self::REFUSED;
        $this->managerLogin = mb_substr($managerLogin, 0, 40);
        $this->decidedOn = $decidedOn;
    }

    public function managerLogin(): string
    {
        return $this->managerLogin;
    }

    public function decidedOn(): ?\DateTimeImmutable
    {
        return $this->decidedOn;
    }
}
