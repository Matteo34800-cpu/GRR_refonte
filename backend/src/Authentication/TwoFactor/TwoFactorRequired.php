<?php

declare(strict_types=1);

namespace App\Authentication\TwoFactor;

use App\User\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;

/** Le mot de passe est bon, mais la connexion attend encore un code. */
final class TwoFactorRequired extends CustomUserMessageAccountStatusException
{
    public function __construct(public readonly User $account)
    {
        parent::__construct('double_auth_titre');
    }
}
