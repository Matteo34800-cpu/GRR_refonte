<?php

declare(strict_types=1);

namespace App\Import;

use App\Booking\BookingType;
use App\Booking\BookingTypeDetails;
use App\Booking\BookingTypeRepository;
use App\Shared\Api\ApiProblem;
use Doctrine\ORM\EntityManagerInterface;

final readonly class BookingTypeImporter extends RowImporter
{
    private const NAME_LENGTH = 30;

    public function __construct(private BookingTypeRepository $types, private EntityManagerInterface $entityManager)
    {
    }

    public function type(): string
    {
        return 'types';
    }

    public function fields(): array
    {
        return [
            new ImportField('type_identifiant', isRequired: true, isUnique: true),
            new ImportField('type_nom', isRequired: true),
            new ImportField('type_ordre'),
            new ImportField('type_couleur_fond'),
            new ImportField('type_couleur_texte'),
            new ImportField('type_couleur_icones'),
            new ImportField('type_disponible'),
        ];
    }

    public function checkField(string $field, array $row, ImportContext $context): void
    {
        $value = $row[$field];
        match ($field) {
            'type_identifiant' => self::checkFormat('/^[A-Z]{1,2}$/', $value, 'admin_import_err_identifiant_type'),
            'type_nom' => self::checkLength($value, self::NAME_LENGTH),
            'type_ordre' => self::checkFormat('/^-?\d{1,9}$/', $value, 'admin_import_err_entier'),
            'type_couleur_fond', 'type_couleur_texte', 'type_couleur_icones' => self::checkFormat('/^#[0-9A-Fa-f]{6}$/', $value, 'admin_import_err_couleur'),
            'type_disponible' => self::checkChoice($value, ['2', '3', '5']),
            default => null,
        };
    }

    public function exists(array $row): bool
    {
        return null !== $this->find($row);
    }

    protected function save(array $row, ImportContext $context): void
    {
        $type = $this->find($row);
        $known = $type?->details() ?? new BookingTypeDetails(backgroundColor: '#FFFFFF');
        $details = new BookingTypeDetails(
            $row['type_nom'],
            $row['type_identifiant'],
            (int) ($row['type_ordre'] ?? $known->position),
            (int) ($row['type_disponible'] ?? $known->minimumLevel),
            $row['type_couleur_fond'] ?? $known->backgroundColor,
            $row['type_couleur_texte'] ?? $known->textColor,
            $row['type_couleur_icones'] ?? $known->iconColor,
        );
        if (null === $type) {
            $this->entityManager->persist(new BookingType($details));
        } else {
            $type->configure($details);
        }
        $this->entityManager->flush();
    }

    /** @param array<string, string> $row */
    private function find(array $row): ?BookingType
    {
        return $this->types->findOneBy(['letter' => $row['type_identifiant']]);
    }

    private static function checkFormat(string $pattern, string $value, string $error): void
    {
        if (1 !== preg_match($pattern, $value)) {
            throw new ApiProblem(422, $error);
        }
    }
}
