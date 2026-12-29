<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\Borrowing;
use Symfony\Component\Validator\Constraints as Assert;

/** Ce qui a changé dans le prêt d'une ressource. Null : pas de changement. */
final readonly class LendingChange
{
    public function __construct(
        #[Assert\Choice(callback: [Borrowing::class, 'keys'], message: 'invalid_parameters')]
        public ?string $state = null,
        public ?bool $isKeyGiven = null,
        public ?bool $isMailReceived = null,
        /** Réclamer tout de suite la ressource par mail. */
        public bool $remindsNow = false,
    ) {
    }
}
