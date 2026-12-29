<?php

declare(strict_types=1);

namespace App\Content;

use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use Doctrine\DBAL\Connection;

/** Liens ajoutés par l'administrateur. Ils partagent leur table avec les pages : seuls ceux qui ont un emplacement sont des liens. */
final readonly class CustomLinks
{
    private const TEXT_LENGTH = 255;
    private const MAX_ORDER = 32767;

    public function __construct(private Connection $connection, private Tables $tables)
    {
    }

    /** @return list<array{id: string, title: string, url: string, minimumStatus: string, opensNewTab: bool, order: int}> */
    public function at(LinkPlace $place): array
    {
        $rows = $this->connection->fetchAllAssociative(
            \sprintf('SELECT nom, titre, lien, statutmini, nouveauonglet, ordre FROM %s WHERE emplacement = ? ORDER BY ordre, titre', $this->table()),
            [$place->value],
        );

        return array_map(static fn (array $row): array => [
            'id' => $row['nom'],
            'title' => StoredText::decode($row['titre']),
            'url' => StoredText::decode($row['lien']),
            'minimumStatus' => $row['statutmini'],
            'opensNewTab' => (bool) $row['nouveauonglet'],
            'order' => (int) $row['ordre'],
        ], $rows);
    }

    /** Emplacement d'un lien, ou null s'il n'existe pas. */
    public function placeOf(string $id): ?LinkPlace
    {
        $place = $this->connection->fetchOne(\sprintf('SELECT emplacement FROM %s WHERE nom = ?', $this->table()), [$id]);

        return false === $place ? null : LinkPlace::tryFrom((int) $place);
    }

    public function add(LinkPlace $place, CustomLinkDetails $details): void
    {
        $this->connection->insert($this->table(), $this->columns($place, $details) + ['nom' => uniqid(), 'systeme' => 0, 'valeur' => '', 'emplacement' => $place->value]);
    }

    public function change(string $id, LinkPlace $place, CustomLinkDetails $details): void
    {
        $this->connection->update($this->table(), $this->columns($place, $details), ['nom' => $id]);
    }

    public function remove(string $id): void
    {
        $this->connection->delete($this->table(), ['nom' => $id]);
    }

    /** @return array<string, string|int> */
    private function columns(LinkPlace $place, CustomLinkDetails $details): array
    {
        return [
            'titre' => StoredText::encode($details->title, self::TEXT_LENGTH),
            'lien' => StoredText::encode($details->url, self::TEXT_LENGTH),
            'statutmini' => \in_array($details->minimumStatus, $place->statuses(), true) ? $details->minimumStatus : ContentPages::FOR_EVERYONE,
            'nouveauonglet' => (int) $details->opensNewTab,
            'ordre' => max(-self::MAX_ORDER, min(self::MAX_ORDER, $details->order)),
        ];
    }

    private function table(): string
    {
        return $this->tables->name('page');
    }
}
