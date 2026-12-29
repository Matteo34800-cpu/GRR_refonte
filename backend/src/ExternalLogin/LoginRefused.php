<?php

declare(strict_types=1);

namespace App\ExternalLogin;

use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;

/** La personne n'entre pas, pour une autre raison que son mot de passe. Le message est une clé de traduction. */
final class LoginRefused extends CustomUserMessageAccountStatusException
{
}
