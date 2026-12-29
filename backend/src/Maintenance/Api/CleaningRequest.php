<?php

declare(strict_types=1);

namespace App\Maintenance\Api;

use App\Maintenance\CleanableData;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CleaningRequest
{
    public function __construct(
        /** @var list<CleanableData> */
        public array $data = [],
        /** « AAAA-MM-JJ » : seulement ce qui précède ce jour. */
        #[Assert\NotBlank(message: 'admin_nettoyage_date_invalide', allowNull: true)]
        #[Assert\Date(message: 'admin_nettoyage_date_invalide')]
        public ?string $before = null,
    ) {
    }

    /** Tout ne s'efface pas jusqu'à une date. */
    #[Assert\IsTrue(message: 'invalid_parameters')]
    public function isPossible(): bool
    {
        return null === $this->before || [] === array_filter($this->data, static fn (CleanableData $data): bool => !$data->isDated());
    }
}
