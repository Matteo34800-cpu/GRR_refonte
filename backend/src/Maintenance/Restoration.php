<?php

declare(strict_types=1);

namespace App\Maintenance;

use App\Shared\Api\ApiProblem;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Remplace la base par une sauvegarde. */
final readonly class Restoration
{
    private const MIME_TYPES = ['text/plain', 'text/x-sql', 'application/sql', 'application/x-sql'];
    private const HEADER = '/^#\*+ BASE DE DONNEES (.*?) \*+/';
    private const HEADER_LINES = 5;

    public function __construct(private Connection $connection, private string $tablePrefix, private bool $isEnabled)
    {
    }

    public function isEnabled(): bool
    {
        return $this->isEnabled;
    }

    /**
     * Vérifie que c'est bien une sauvegarde de GRR.
     *
     * @return array{database: string, information: list<string>} ce que son en-tête dit d'elle
     *
     * @throws ApiProblem
     */
    public function read(UploadedFile $upload): array
    {
        if (!$this->isEnabled) {
            throw new ApiProblem(403, 'admin_open_mysql_desactive');
        }
        if (!$upload->isValid()) {
            throw new ApiProblem(422, 'admin_open_mysql_lecture');
        }
        if ('sql' !== strtolower($upload->getClientOriginalExtension())) {
            throw new ApiProblem(422, 'admin_open_mysql_extension');
        }
        if (!\in_array($upload->getMimeType(), self::MIME_TYPES, true)) {
            throw new ApiProblem(422, 'admin_open_mysql_type');
        }
        $file = new \SplFileObject($upload->getPathname());
        if (1 !== preg_match(self::HEADER, $file->fgets(), $header)) {
            throw new ApiProblem(422, 'admin_open_mysql_pas_grr');
        }
        $information = [];
        for ($line = 0; $line < self::HEADER_LINES && !$file->eof(); ++$line) {
            $information[] = trim($file->fgets(), "# \r\n");
        }

        return ['database' => $header[1], 'information' => array_values(array_filter($information))];
    }

    /**
     * Continue après une erreur : la base est déjà en partie remplacée.
     *
     * @return array{count: int, errors: list<string>} nombre de requêtes, et celles qui ont échoué
     */
    public function run(UploadedFile $upload): array
    {
        $this->read($upload);
        set_time_limit(0);
        // Une sauvegarde ne touche que les tables de GRR : ne rien exécuter d'autre
        $allowed = \sprintf('/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO) `?%s_\w+`?[\s(;]/i', preg_quote($this->tablePrefix, '/'));
        $count = 0;
        $errors = [];
        foreach ($this->statements(new \SplFileObject($upload->getPathname())) as $statement) {
            ++$count;
            try {
                if (1 !== preg_match($allowed, $statement)) {
                    $errors[] = $statement;
                    continue;
                }
                $this->connection->executeStatement($statement);
            } catch (Exception) {
                $errors[] = $statement;
            }
        }

        return ['count' => $count, 'errors' => $errors];
    }

    /** @return iterable<string> */
    private function statements(\SplFileObject $file): iterable
    {
        $statement = '';
        while (!$file->eof()) {
            $line = $file->fgets();
            if ('' === $statement && ('' === trim($line) || str_starts_with($line, '#'))) {
                continue;
            }
            $statement .= $line;
            if (str_ends_with(rtrim($line), ';')) {
                yield $statement;
                $statement = '';
            }
        }
        if ('' !== trim($statement)) {
            yield $statement;
        }
    }
}
