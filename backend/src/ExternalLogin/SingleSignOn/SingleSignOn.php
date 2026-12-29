<?php

declare(strict_types=1);

namespace App\ExternalLogin\SingleSignOn;

use App\ExternalLogin\ExternalAccounts;
use App\ExternalLogin\ExternalPerson;
use App\ExternalLogin\Ldap\Directory;
use App\ExternalLogin\LoginRefused;
use App\ExternalLogin\StatusMappings;
use App\Settings\Settings;
use App\User\User;
use App\User\UserStatus;
use Symfony\Component\HttpFoundation\Request;

/** Connexion unique choisie par l'administrateur, et compte GRR de celui qu'elle a reconnu. */
final readonly class SingleSignOn
{
    /** Dans la session de ceux qui sont entrés par là. */
    public const SESSION_KEY = 'single_sign_on';

    /** @param string $loginVariable variable du serveur web où il écrit l'identifiant qu'il a vérifié */
    public function __construct(private Settings $settings, private ExternalAccounts $accounts, private Directory $directory, private StatusMappings $mappings, private string $loginVariable)
    {
    }

    public function kind(): ?SsoKind
    {
        return SsoKind::tryFrom(explode('_', $this->settings->string('sso_statut'))[0]);
    }

    /** L'accueil reste ouvert à ceux que le service ne connaît pas encore, au lieu de les y envoyer. */
    public function isOptional(): bool
    {
        return $this->settings->bool('sso_redirection_accueil_grr');
    }

    /** Personne identifiée par le serveur web. Une visite ne peut pas fournir elle-même cette variable. */
    public function fromServer(Request $request): ?ExternalPerson
    {
        $read = static fn (string $name): string => '' === $name || !\is_scalar($value = $request->server->get($name)) ? '' : trim((string) $value);
        $login = $read($this->loginVariable);

        return '' === $login ? null : new ExternalPerson(
            $login,
            $read($this->settings->text('http_champ_nom')),
            $read($this->settings->text('http_champ_prenom')),
            $read($this->settings->text('http_champ_email')),
        );
    }

    /** @throws LoginRefused */
    public function open(ExternalPerson $person): User
    {
        if ($this->directory->isActive()) {
            $known = $this->directory->lookUp($person->login);
            $person = null === $known ? $person : $person->completing($known);
        }

        return $this->accounts->open($person, $this->statusOf($person));
    }

    private function statusOf(ExternalPerson $person): UserStatus
    {
        $default = str_ends_with($this->settings->string('sso_statut'), '_utilisateur') ? UserStatus::User : UserStatus::Visitor;
        if (SsoKind::Cas === $this->kind()) {
            return $this->settings->bool('sso_ac_corr_profil_statut') && '' !== $person->jobCode ? $this->mappings->statusOf($person->jobCode, $person->jobLabel, $default) : $default;
        }
        $domain = strtolower($this->settings->text('http_sso_domain'));

        return SsoKind::Http === $this->kind() && '' !== $domain && str_ends_with(strtolower($person->email), "@$domain")
            ? UserStatus::tryFrom($this->settings->string('http_sso_statut_domain')) ?? $default
            : $default;
    }
}
