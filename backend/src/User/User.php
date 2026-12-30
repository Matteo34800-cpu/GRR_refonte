<?php

declare(strict_types=1);

namespace App\User;

use App\Shared\Text\StoredText;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'utilisateurs')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    private const ACTIVE = 'actif';
    private const INACTIVE = 'inactif';
    private const NAME_LENGTH = 30;
    private const PHONE_LENGTH = 20;

    #[ORM\Id]
    #[ORM\Column(length: 190)]
    private string $login;

    #[ORM\Column(name: 'nom', length: 30)]
    private string $lastName = '';

    #[ORM\Column(name: 'prenom', length: 30)]
    private string $firstName = '';

    #[ORM\Column(length: 200)]
    private string $password = '';

    #[ORM\Column(name: 'changepwd')]
    private bool $mustChangePassword = false;

    #[ORM\Column(length: 100)]
    private string $email = '';

    #[ORM\Column(name: 'telephone_mobile', length: 20)]
    private string $mobilePhone = '';

    #[ORM\Column(name: 'telephone_fixe', length: 20)]
    private string $landlinePhone = '';

    #[ORM\Column(name: 'statut', length: 30)]
    private string $status = '';

    #[ORM\Column(name: 'etat', length: 20)]
    private string $state = '';

    #[ORM\Column(length: 10)]
    private string $source = 'local';

    #[ORM\Column(name: 'double_auth', length: 50)]
    private string $twoFactorMethod = '';

    #[ORM\Column(name: 'default_site')]
    private int $defaultSite = 0;

    #[ORM\Column(name: 'default_area')]
    private int $defaultArea = 0;

    #[ORM\Column(name: 'default_room')]
    private int $defaultRoom = 0;

    #[ORM\Column(name: 'default_style', length: 50)]
    private string $theme = '';

    #[ORM\Column(name: 'default_list_type', length: 50)]
    private string $listType = '';

    #[ORM\Column(name: 'default_language', length: 8)]
    private string $locale = '';

    #[ORM\Column(name: 'desactive_mail')]
    private bool $refusesMails = false;

    /** Note des gestionnaires, que la personne ne voit pas. */
    #[ORM\Column(name: 'commentaire', type: 'text', nullable: true)]
    private ?string $comment = null;

    #[ORM\Column(name: 'popup')]
    private bool $hasUnreadAnnouncement = false;

    public function __construct(string $login)
    {
        $this->login = strtoupper($login);
        $this->state = self::ACTIVE;
    }

    /** Tout ce qu'un gestionnaire choisit, sauf le mot de passe. */
    public function configure(UserDetails $details): void
    {
        $this->rename($details->lastName, $details->firstName);
        $this->changeEmail($details->email);
        $this->changePhones($details->mobilePhone, $details->landlinePhone);
        $this->prefer($details->preferences);
        $this->status = $details->status->value;
        $this->activate($details->isActive);
        $this->source = $details->isLocal ? 'local' : 'ext';
        $this->mustChangePassword = $details->mustChangePassword;
        $this->refusesMails = $details->refusesMails;
        $this->comment = StoredText::encode($details->comment);
        if (!$details->isLocal) {
            $this->password = '';
        }
    }

    public function details(): UserDetails
    {
        return new UserDetails(
            lastName: $this->lastName(),
            firstName: $this->firstName(),
            email: $this->email,
            mobilePhone: $this->mobilePhone(),
            landlinePhone: $this->landlinePhone(),
            status: $this->status(),
            isActive: $this->isActive(),
            isLocal: $this->isLocal(),
            mustChangePassword: $this->mustChangePassword,
            refusesMails: $this->refusesMails,
            comment: StoredText::decode($this->comment),
            preferences: $this->preferences(),
        );
    }

    public function activate(bool $isActive = true): void
    {
        $this->state = $isActive ? self::ACTIVE : self::INACTIVE;
    }

    /** L'ancienne version compare et enregistre partout les identifiants en majuscules. */
    public function getUserIdentifier(): string
    {
        return strtoupper($this->login) ?: throw new \LogicException('Compte sans identifiant.');
    }

    public function firstName(): string
    {
        return StoredText::decode($this->firstName);
    }

    public function lastName(): string
    {
        return StoredText::decode($this->lastName);
    }

    public function fullName(): string
    {
        return $this->firstName().' '.$this->lastName();
    }

    public function email(): string
    {
        return $this->email;
    }

    public function mobilePhone(): string
    {
        return StoredText::decode($this->mobilePhone);
    }

    public function landlinePhone(): string
    {
        return StoredText::decode($this->landlinePhone);
    }

    public function rename(string $lastName, string $firstName): void
    {
        $this->lastName = StoredText::encode($lastName, self::NAME_LENGTH);
        $this->firstName = StoredText::encode($firstName, self::NAME_LENGTH);
    }

    public function changeEmail(string $email): void
    {
        $this->email = $email;
    }

    public function changePhones(string $mobilePhone, string $landlinePhone): void
    {
        $this->mobilePhone = StoredText::encode($mobilePhone, self::PHONE_LENGTH);
        $this->landlinePhone = StoredText::encode($landlinePhone, self::PHONE_LENGTH);
    }

    /** Un statut inconnu donne les droits les plus faibles. */
    public function status(): UserStatus
    {
        return UserStatus::tryFrom($this->status) ?? UserStatus::Visitor;
    }

    public function isAdministrator(): bool
    {
        return UserStatus::Administrator === $this->status();
    }

    /** Seul un administrateur touche aux comptes des gestionnaires et des administrateurs. */
    public function canManage(self $user): bool
    {
        return $this->canGive($user->status());
    }

    public function canGive(UserStatus $status): bool
    {
        return $this->isAdministrator() || !\in_array($status, [UserStatus::UserManager, UserStatus::Administrator], true);
    }

    /** @return list<UserStatus> statuts que cette personne peut donner */
    public function givableStatuses(): array
    {
        return array_values(array_filter(UserStatus::cases(), $this->canGive(...)));
    }

    /** Un compte désactivé perd ses droits aussitôt, même si sa session est encore ouverte. */
    public function getRoles(): array
    {
        return $this->isActive() ? [$this->status()->role()] : [];
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $hash): void
    {
        $this->password = $hash;
    }

    /** Mot de passe choisi par la personne elle-même. */
    public function changePassword(string $hash): void
    {
        $this->password = $hash;
        $this->mustChangePassword = false;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    /** Compte actif, avec une adresse, qui n'a pas refusé les notifications. */
    public function canBeNotified(): bool
    {
        return $this->isActive() && '' !== $this->email && !$this->refusesMails;
    }

    /** L'annonce de l'administrateur est montrée après chaque connexion, jusqu'à ce que la personne demande de ne plus la voir. */
    public function hasUnreadAnnouncement(): bool
    {
        return $this->hasUnreadAnnouncement;
    }

    public function dismissAnnouncement(): void
    {
        $this->hasUnreadAnnouncement = false;
    }

    public function isActive(): bool
    {
        return self::INACTIVE !== $this->state;
    }

    public function isLocal(): bool
    {
        return 'local' === $this->source;
    }

    public function mustChangePassword(): bool
    {
        return $this->mustChangePassword;
    }

    public function requirePasswordChange(): void
    {
        $this->mustChangePassword = true;
    }

    public function twoFactorMethod(): string
    {
        return $this->twoFactorMethod;
    }

    /** @param string $method vide : aucune */
    public function chooseTwoFactorMethod(string $method): void
    {
        $this->twoFactorMethod = $method;
    }

    public function preferences(): Preferences
    {
        return new Preferences($this->listType, $this->defaultSite, $this->defaultArea, $this->defaultRoom, $this->theme, $this->locale());
    }

    public function prefer(Preferences $preferences): void
    {
        $this->listType = $preferences->listType;
        $this->defaultSite = $preferences->site;
        $this->defaultArea = $preferences->area;
        $this->defaultRoom = $preferences->room;
        $this->theme = $preferences->theme;
        $this->locale = $preferences->locale;
    }

    public function defaultSite(): int
    {
        return $this->defaultSite;
    }

    public function defaultArea(): int
    {
        return $this->defaultArea;
    }

    public function defaultRoom(): int
    {
        return $this->defaultRoom;
    }

    public function theme(): string
    {
        return $this->theme;
    }

    public function listType(): string
    {
        return $this->listType;
    }

    public function locale(): string
    {
        return trim($this->locale);
    }

    /**
     * La session ne contient qu'une empreinte du mot de passe : elle suffit à détecter son changement.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }
}
