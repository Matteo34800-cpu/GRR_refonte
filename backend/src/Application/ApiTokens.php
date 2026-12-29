<?php

declare(strict_types=1);

namespace App\Application;

use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/** Jetons par lesquels d'autres applications agissent au nom d'une personne. */
final readonly class ApiTokens
{
    public function __construct(private Connection $connection, private Tables $tables, private ClockInterface $clock)
    {
    }

    public function countActive(): int
    {
        return (int) $this->connection->fetchOne("SELECT COUNT(*) FROM {$this->tables->name('api_token')} WHERE date_expiration > ?", [$this->clock->now()->getTimestamp()]);
    }

    /** Toutes les applications devront se reconnecter. */
    public function revokeAll(): void
    {
        $this->connection->executeStatement("DELETE FROM {$this->tables->name('api_token')}");
    }
}
