<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

/** Compte avec lequel essayer le serveur de courrier. */
final readonly class MailboxCredentials
{
    public function __construct(
        public string $login = '',
        #[\SensitiveParameter]
        public string $password = '',
    ) {
    }
}
