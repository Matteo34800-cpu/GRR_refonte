<?php

declare(strict_types=1);

namespace App\Module;

/** Le module sait reconnaître des personnes par un identifiant et un mot de passe que GRR ne connaît pas. Il passe avant LDAP et IMAP. */
interface AcceptsPasswords extends Module
{
    /** @return ?string identifiant du compte GRR à ouvrir, qui doit exister ; nul si le module ne reconnaît pas cette personne */
    public function accountFor(string $login, #[\SensitiveParameter] string $password): ?string;
}
