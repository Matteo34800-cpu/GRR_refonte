<?php

declare(strict_types=1);

namespace App\Installation;

use App\Shared\Api\ApiProblem;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DatabaseException;

/** Crée les tables de GRR, puis enregistre la connexion : c'est ce fichier qui ouvre le site et ferme l'assistant. */
final readonly class Installer
{
    public function __construct(
        private Installation $installation,
        private ConnectionFile $file,
        private DatabaseServer $server,
        private Schema $schema,
    ) {
    }

    /** @return array{ConnectionSettings, list<string>} connexion qui fonctionne et bases visibles */
    public function databases(ConnectionSettings $settings): array
    {
        [$settings, $connection] = $this->connect($settings);

        return [$settings, $this->server->databases($connection)];
    }

    public function createDatabase(ConnectionSettings $settings): void
    {
        [, $connection] = $this->connect($settings->withoutDatabase());
        $this->server->create($connection, $settings->database);
    }

    /** @return array{ConnectionSettings, Connection} */
    public function select(ConnectionSettings $settings): array
    {
        $this->denyIfConfigured();

        return ('' === $settings->database ? null : $this->server->connect($settings)) ?? throw new ApiProblem(422, 'selection_impossible');
    }

    public function install(ConnectionSettings $settings, NewSite $site): void
    {
        [$settings, $connection] = $this->select($settings);
        // Les tables existantes vont être remplacées : on s'assure d'abord de pouvoir aller au bout
        if (!$this->file->isWritable()) {
            throw $this->unwritable();
        }
        try {
            $this->schema->createTables($connection, $settings->tablePrefix, $site);
            $this->schema->insertSettings($connection, $settings->tablePrefix, $site);
        } catch (DatabaseException $exception) {
            throw new ApiProblem(422, 'creation_echec', details: ['reason' => $exception->getPrevious()?->getMessage() ?? $exception->getMessage()]);
        }
        try {
            $this->file->write($settings);
        } catch (\RuntimeException) {
            throw $this->unwritable();
        }
    }

    /** @return array{ConnectionSettings, Connection} */
    private function connect(ConnectionSettings $settings): array
    {
        $this->denyIfConfigured();

        return $this->server->connect($settings) ?? throw new ApiProblem(422, 'connexion_echec');
    }

    private function denyIfConfigured(): void
    {
        if ($this->installation->isConfigured()) {
            throw new ApiProblem(403, 'deja_installe');
        }
    }

    private function unwritable(): ApiProblem
    {
        return new ApiProblem(409, 'droits_ecriture', ['%fichier%' => $this->file->name()]);
    }
}
