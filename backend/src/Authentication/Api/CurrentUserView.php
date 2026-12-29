<?php

declare(strict_types=1);

namespace App\Authentication\Api;

use App\Access\AccessLevel;
use App\Access\UserAccessLoader;
use App\Authentication\SessionLog;
use App\Booking\Moderation;
use App\Settings\Settings;
use App\User\User;

/** Ce que l'interface a besoin de savoir sur la personne qui l'utilise, connectée ou non. */
final readonly class CurrentUserView
{
    private const REQUESTS_FOR_EVERYONE = 1;
    private const REQUESTS_FOR_SIGNED_IN_VISITORS = 2;

    public function __construct(private UserAccessLoader $accessLoader, private Settings $settings, private SessionLog $sessions, private Moderation $moderation)
    {
    }

    /** @return array<string, mixed> */
    public function of(?User $user): array
    {
        $access = $this->accessLoader->load($user);
        $level = $access->highestLevel();

        return [
            'user' => $user ? [
                'login' => $user->getUserIdentifier(),
                'firstName' => $user->firstName(),
                'lastName' => $user->lastName(),
                'mustChangePassword' => $user->mustChangePassword(),
                'theme' => $user->theme() ?: null,
                'locale' => $user->locale() ?: null,
            ] : null,
            'permissions' => [
                'administrate' => $access->canAdministrate(),
                'search' => $level->atLeast($this->settings->int('allow_search_level')),
                'requestBooking' => $this->canRequestBooking($level),
            ],
            'pendingModerations' => \count($this->moderation->pending($access)),
            'connectedUsers' => AccessLevel::Administrator === $level ? $this->sessions->countOpenSessions() : null,
        ];
    }

    /** Le formulaire de demande s'adresse à ceux qui ne peuvent pas réserver eux-mêmes. */
    private function canRequestBooking(AccessLevel $level): bool
    {
        return match ($this->settings->int('mail_etat_destinataire')) {
            self::REQUESTS_FOR_EVERYONE => !$level->atLeast(AccessLevel::User),
            self::REQUESTS_FOR_SIGNED_IN_VISITORS => AccessLevel::Visitor === $level,
            default => false,
        };
    }
}
