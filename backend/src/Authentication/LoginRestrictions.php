<?php

declare(strict_types=1);

namespace App\Authentication;

use App\Settings\Settings;
use App\User\User;
use App\User\UserStatus;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;

/**
 * Règles qui refusent l'accès à un compte dont le mot de passe est pourtant correct.
 * Le message des exceptions est une clé de traduction.
 */
final readonly class LoginRestrictions
{
    private const TWO_FACTOR_FOR_ADMINISTRATORS = 2;
    private const TWO_FACTOR_FOR_ALL = 3;

    public function __construct(private Settings $settings, private ClockInterface $clock)
    {
    }

    public function checkLogin(User $user, string $ip): void
    {
        if (!$user->isActive()) {
            throw new CustomUserMessageAccountStatusException('connexion_a_grr_non_autorisee');
        }
        if (!$user->isAdministrator()) {
            if ($this->settings->bool('disable_login')) {
                throw new CustomUserMessageAccountStatusException('msg_login3');
            }
            if (!$this->isIpAllowed($ip)) {
                throw new CustomUserMessageAccountStatusException('echec_authentification_ip');
            }
            if (!$this->isOpenNow()) {
                throw new CustomUserMessageAccountStatusException('echec_authentification_horaire', ['%from%' => $this->settings->string('horaireconnexionde'), '%to%' => $this->settings->string('horaireconnexiona')]);
            }
        }
        if ($this->requiresTwoFactor($user)) {
            // La saisie du code n'est pas encore portée : refuser plutôt que contourner la protection
            throw new CustomUserMessageAccountStatusException('double_auth_impossible');
        }
    }

    /** Une session ouverte s'arrête aussi quand le site ferme ou que l'heure autorisée est passée. */
    public function allowsOpenSession(User $user): bool
    {
        return $user->isAdministrator() || (!$this->settings->bool('disable_login') && $this->isOpenNow());
    }

    private function isIpAllowed(string $ip): bool
    {
        $allowed = array_values(array_filter(array_map(trim(...), explode(';', $this->settings->string('ip_autorise')))));

        return [] === $allowed || IpUtils::checkIp($ip, $allowed);
    }

    private function isOpenNow(): bool
    {
        $from = $this->settings->string('horaireconnexionde');
        $to = $this->settings->string('horaireconnexiona');
        if ('' === $from || '' === $to) {
            return true;
        }
        $timezone = $this->settings->timezone();
        $now = $this->clock->now()->setTimezone($timezone)->format('H:i');

        return $now >= (new \DateTimeImmutable($from, $timezone))->format('H:i')
            && $now <= (new \DateTimeImmutable($to, $timezone))->format('H:i');
    }

    private function requiresTwoFactor(User $user): bool
    {
        return match ($this->settings->int('double_auth')) {
            0 => false,
            self::TWO_FACTOR_FOR_ALL => true,
            self::TWO_FACTOR_FOR_ADMINISTRATORS => '' !== $user->twoFactorMethod()
                || \in_array($user->status(), [UserStatus::Administrator, UserStatus::UserManager], true),
            default => '' !== $user->twoFactorMethod(),
        };
    }
}
