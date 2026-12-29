<?php

declare(strict_types=1);

namespace App\Content;

use App\Access\AccessLevel;
use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use App\User\UserStatus;
use Doctrine\DBAL\Connection;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

/** Pages et liens que l'administrateur ajoute au site. */
final readonly class ContentPages
{
    /** Page montrée à chacun après sa connexion, jusqu'à ce qu'il demande de ne plus la voir. */
    public const ANNOUNCEMENT = 'popup';

    private const FOR_EVERYONE = 'nc';

    public function __construct(private Connection $connection, private Tables $tables, private HtmlSanitizerInterface $htmlSanitizer)
    {
    }

    /** @return array{title: string, html: string}|null null aussi pour les textes internes, comme les modèles de mails */
    public function find(string $name): ?array
    {
        $page = $this->connection->fetchAssociative(\sprintf('SELECT titre, valeur FROM %s WHERE nom = ? AND systeme = 0', $this->tables->name('page')), [$name]);

        return $page ? ['title' => StoredText::decode($page['titre']), 'html' => $this->htmlSanitizer->sanitize($page['valeur'])] : null;
    }

    /** Change le contenu d'une page fournie avec GRR. */
    public function write(string $name, string $html): void
    {
        $this->connection->update($this->tables->name('page'), ['valeur' => $html], ['nom' => $name]);
    }

    /** @return list<array{label: string, url: string, opensNewTab: bool}> */
    public function links(LinkPlace $place, AccessLevel $level): array
    {
        $rows = $this->connection->fetchAllAssociative(
            \sprintf('SELECT titre, lien, nouveauonglet, statutmini FROM %s WHERE emplacement = ? ORDER BY ordre', $this->tables->name('page')),
            [$place->value],
        );

        return array_values(array_map(
            static fn (array $row): array => ['label' => $row['titre'], 'url' => $row['lien'], 'opensNewTab' => (bool) $row['nouveauonglet']],
            array_filter($rows, static fn (array $row): bool => self::isShownTo($row['statutmini'], $level)),
        ));
    }

    private static function isShownTo(string $minimumStatus, AccessLevel $level): bool
    {
        if (self::FOR_EVERYONE === $minimumStatus) {
            return true;
        }
        $minimum = match (UserStatus::tryFrom($minimumStatus)) {
            UserStatus::Visitor => AccessLevel::Visitor,
            UserStatus::User => AccessLevel::User,
            UserStatus::UserManager => AccessLevel::RoomManager,
            UserStatus::Administrator => AccessLevel::Administrator,
            null => null,
        };

        return null !== $minimum && $level->atLeast($minimum);
    }
}
