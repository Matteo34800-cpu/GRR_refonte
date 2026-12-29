<?php

declare(strict_types=1);

namespace App\Content;

use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

/** Textes que l'administrateur rédige pour les pages du site. */
final readonly class ContentPages
{
    public function __construct(private Connection $connection, private Tables $tables, private HtmlSanitizerInterface $htmlSanitizer)
    {
    }

    /** @return array{title: string, html: string}|null */
    public function find(string $name): ?array
    {
        $page = $this->connection->fetchAssociative(\sprintf('SELECT titre, valeur FROM %s WHERE nom = ?', $this->tables->name('page')), [$name]);

        return $page ? ['title' => $page['titre'], 'html' => $this->htmlSanitizer->sanitize($page['valeur'])] : null;
    }
}
