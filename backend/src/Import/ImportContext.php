<?php

declare(strict_types=1);

namespace App\Import;

use App\Access\UserAccess;
use App\User\User;

/** Qui importe, et ce qui est choisi pour tout le fichier. */
final readonly class ImportContext
{
    /**
     * @param ?\DateTimeImmutable $firstDay période d'un emploi du temps
     */
    public function __construct(
        public User $user,
        public UserAccess $access,
        public string $multipleSeparator = ',',
        public ?\DateTimeImmutable $firstDay = null,
        public ?\DateTimeImmutable $lastDay = null,
    ) {
    }

    /** @return list<string> */
    public function split(string $value): array
    {
        return array_values(array_filter(array_map(trim(...), explode($this->multipleSeparator ?: ',', $value)), static fn (string $part): bool => '' !== $part));
    }
}
