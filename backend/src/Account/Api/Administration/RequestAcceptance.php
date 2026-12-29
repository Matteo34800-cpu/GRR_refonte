<?php

declare(strict_types=1);

namespace App\Account\Api\Administration;

use App\User\UserStatus;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class RequestAcceptance
{
    public function __construct(
        public string $login,
        /** Une demande ne peut pas donner un compte de gestionnaire. */
        #[Assert\Choice(choices: [UserStatus::Visitor, UserStatus::User], message: 'erreur_choix_statut')]
        public UserStatus $status,
    ) {
    }
}
