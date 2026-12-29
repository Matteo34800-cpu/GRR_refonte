<?php

declare(strict_types=1);

namespace App\BookingRequest;

use App\Access\AccessLevel;
use App\Settings\Settings;
use App\User\User;

/** À qui s'adresse le formulaire de demande, selon le réglage de l'administrateur. */
final readonly class RequestForm
{
    private const FOR_EVERYONE = 1;
    private const FOR_SIGNED_IN_VISITORS = 2;

    public function __construct(private Settings $settings)
    {
    }

    public function isOpenTo(?User $user): bool
    {
        return match ($this->settings->int('mail_etat_destinataire')) {
            self::FOR_EVERYONE => true,
            self::FOR_SIGNED_IN_VISITORS => null !== $user,
            default => false,
        };
    }

    /** Le lien n'est montré qu'à ceux qui ne peuvent pas réserver eux-mêmes. */
    public function isOfferedTo(?User $user, AccessLevel $level): bool
    {
        return $this->isOpenTo($user) && !$level->atLeast(AccessLevel::User);
    }

    public function needsCaptcha(): bool
    {
        return $this->settings->bool('mail_contact_resa_captcha');
    }
}
