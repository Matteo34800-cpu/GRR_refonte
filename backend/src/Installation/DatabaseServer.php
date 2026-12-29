<?php

declare(strict_types=1);

namespace App\Installation;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception as DatabaseException;

/** Serveur de base de données donné pendant l'installation, avant que GRR ait sa propre connexion. */
final class DatabaseServer
{
    private const TIMEOUT = 5;

    /**
     * @return array{ConnectionSettings, Connection}|null null si la connexion est refusée
     */
    public function connect(ConnectionSettings $settings): ?array
    {
        // Certains hébergeurs attendent une adresse vide plutôt que « localhost »
        foreach ('localhost' === $settings->host ? ['localhost', ''] : [$settings->host] as $host) {
            $connection = DriverManager::getConnection([
                'driver' => 'pdo_mysql',
                'host' => $host,
                'port' => $settings->port,
                'user' => $settings->user,
                'password' => $settings->password,
                'charset' => 'utf8mb4',
                'driverOptions' => [\PDO::ATTR_TIMEOUT => self::TIMEOUT],
                ...'' === $settings->database ? [] : ['dbname' => $settings->database],
            ]);
            try {
                $connection->executeQuery('SELECT 1');

                return [$settings->withHost($host), $connection];
            } catch (DatabaseException) {
            }
        }

        return null;
    }

    /** @return list<string> vide si l'hébergeur interdit de lister les bases */
    public function databases(Connection $connection): array
    {
        try {
            return array_map(strval(...), $connection->fetchFirstColumn('SHOW DATABASES'));
        } catch (DatabaseException) {
            return [];
        }
    }

    /** Sans effet si la base existe ou si l'utilisateur n'a pas le droit d'en créer : la connexion qui suit tranche. */
    public function create(Connection $connection, string $database): void
    {
        try {
            $connection->executeStatement(\sprintf('CREATE DATABASE `%s` CHARACTER SET utf8mb4', $database));
        } catch (DatabaseException) {
        }
    }
}
