<?php

declare(strict_types=1);

namespace App\Account\Api\Administration;

use App\Shared\Validation\ListOf;

/** Ce qui accompagne les renseignements d'un compte. */
final readonly class AccountForm
{
    public function __construct(
        /** Seulement pour un nouveau compte. */
        public string $login = '',
        /** @var list<int> */
        #[ListOf('int')]
        public array $groups = [],
        /** Vide pour le garder. */
        #[\SensitiveParameter]
        public string $password = '',
        /** Envoyer son identifiant et son mot de passe à la personne. */
        public bool $sendsMail = false,
        public bool $resetsTwoFactor = false,
    ) {
    }
}
