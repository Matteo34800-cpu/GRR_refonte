<?php

declare(strict_types=1);

namespace App\Authentication\TwoFactor;

use App\Settings\Settings;
use App\User\User;
use App\User\UserStatus;
use Symfony\Component\HttpFoundation\Request;

/**
 * Second facteur demandé après le mot de passe : un code à usage unique envoyé par mail.
 * Si plus personne ne peut se connecter, TWO_FACTOR_DISABLED=1 dans .env.local lève la protection.
 */
final readonly class TwoFactor
{
    /** Valeur enregistrée dans le compte. */
    public const MAIL = 'mail';

    public function __construct(private Settings $settings, private TrustedDevices $devices, private bool $isDisabled)
    {
    }

    public function mode(): TwoFactorMode
    {
        return $this->isDisabled ? TwoFactorMode::Off : TwoFactorMode::tryFrom($this->settings->int('double_auth')) ?? TwoFactorMode::Off;
    }

    public function isMandatoryFor(User $user): bool
    {
        return match ($this->mode()) {
            TwoFactorMode::Everyone => true,
            TwoFactorMode::Administrators => \in_array($user->status(), [UserStatus::Administrator, UserStatus::UserManager], true),
            default => false,
        };
    }

    /** Vrai aussi quand aucun code ne peut être envoyé : la connexion est alors refusée, jamais ouverte sans code. */
    public function isActiveFor(User $user): bool
    {
        return TwoFactorMode::Off !== $this->mode() && ('' !== $user->twoFactorMethod() || $this->isMandatoryFor($user));
    }

    public function isRequiredFor(User $user, Request $request): bool
    {
        return $this->isActiveFor($user) && !$this->devices->isTrusted($user, $request);
    }

    public function canSendCodeTo(User $user): bool
    {
        return $this->settings->mailEnabled() && '' !== $user->email();
    }
}
