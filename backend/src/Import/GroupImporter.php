<?php

declare(strict_types=1);

namespace App\Import;

use App\Access\Group;
use App\Access\GroupDetails;
use App\Access\GroupRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class GroupImporter extends RowImporter
{
    public function __construct(private GroupRepository $groups, private EntityManagerInterface $entityManager)
    {
    }

    public function type(): string
    {
        return 'groupes';
    }

    public function fields(): array
    {
        return [new ImportField('gr_nom', isRequired: true, isUnique: true), new ImportField('gr_description'), new ImportField('gr_archiver')];
    }

    public function checkField(string $field, array $row, ImportContext $context): void
    {
        match ($field) {
            'gr_nom' => self::checkLength($row[$field], Group::NAME_LENGTH),
            'gr_archiver' => self::checkChoice($row[$field], ['0', '1']),
            default => null,
        };
    }

    public function exists(array $row): bool
    {
        return null !== $this->groups->named($row['gr_nom']);
    }

    protected function save(array $row, ImportContext $context): void
    {
        $group = $this->groups->named($row['gr_nom']);
        $description = $row['gr_description'] ?? $group?->description() ?? '';
        $isArchived = isset($row['gr_archiver']) ? '1' === $row['gr_archiver'] : ($group?->isArchived() ?? false);
        $details = new GroupDetails($row['gr_nom'], $description, $isArchived);
        if (null === $group) {
            $this->entityManager->persist(new Group($details));
        } else {
            $group->configure($details);
        }
        $this->entityManager->flush();
    }
}
