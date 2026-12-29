<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Shared\Validation\ListOf;

/** Tous les participants : la liste remplace la précédente. */
final readonly class ParticipantList
{
    public function __construct(
        /** @var list<string> identifiants */
        #[ListOf('string')]
        public array $logins = [],
    ) {
    }
}
