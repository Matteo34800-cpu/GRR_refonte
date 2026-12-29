<?php

declare(strict_types=1);

namespace App\ExternalLogin\Mailbox;

/** Comment joindre le serveur de courrier. */
final readonly class MailboxAccess
{
    public function __construct(
        public string $address,
        public int $port,
        public bool $isPop,
        /** Connexion chiffrée dès le début. */
        public bool $usesSsl,
        /** Passage au chiffrement après la connexion : obligatoire, refusé, ou s'il est proposé (nul). */
        public ?bool $usesTls,
        public bool $checksCertificate,
    ) {
    }
}
