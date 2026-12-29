<?php

declare(strict_types=1);

namespace App\Import\Api;

use App\Shared\Validation\ListOf;
use Symfony\Component\Validator\Constraints as Assert;

/** Contenu d'un fichier déjà lu, et le sens de ses colonnes. */
final readonly class ImportRequest
{
    public function __construct(
        public string $type,
        public string $format,
        /** @var array<int, string> champ de chaque colonne, vide pour l'ignorer */
        #[ListOf('string')]
        public array $columns,
        /** @var list<mixed> lignes telles que lues dans le fichier : des listes de textes */
        public array $rows,
        public string $multipleSeparator = '',
        public ?\DateTimeImmutable $firstDay = null,
        public ?\DateTimeImmutable $lastDay = null,
    ) {
    }

    /** @return list<list<string>> */
    public function lines(): array
    {
        return array_map(static fn (mixed $row): array => \is_array($row) ? array_values(array_filter($row, is_string(...))) : [], $this->rows);
    }

    /** Un fichier peut avoir des milliers de lignes : une contrainte par case serait trop lente. */
    #[Assert\IsTrue(message: 'invalid_parameters')]
    public function hasTextCells(): bool
    {
        foreach ($this->rows as $row) {
            if (!\is_array($row) || $row !== array_filter($row, is_string(...))) {
                return false;
            }
        }

        return true;
    }
}
