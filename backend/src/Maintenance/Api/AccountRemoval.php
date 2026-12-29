<?php

declare(strict_types=1);

namespace App\Maintenance\Api;

use App\User\UserStatus;
use Symfony\Component\Validator\Constraints as Assert;

/** Comptes à supprimer : ceux de ces statuts et de ce groupe. */
final readonly class AccountRemoval
{
    public function __construct(
        /** @var list<UserStatus> */
        #[Assert\All([new Assert\Choice(choices: [UserStatus::Visitor, UserStatus::User], message: 'invalid_parameters')])]
        public array $statuses = [],
        public ?int $group = null,
    ) {
    }
}
