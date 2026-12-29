<?php

declare(strict_types=1);

namespace App\PublicApi;

use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/** Un programme qui essaie des mots de passe est arrêté, quels que soient les identifiants essayés. */
final readonly class FailedLogins
{
    private const MAX_FAILURES = 10;
    private const WINDOW = 900;

    private string $table;

    public function __construct(private Connection $connection, private ClockInterface $clock, Tables $tables)
    {
        $this->table = $tables->name('api_echec');
    }

    public function refuseTooMany(string $ip): void
    {
        $since = $this->clock->now()->getTimestamp() - self::WINDOW;
        $count = $this->connection->fetchOne("SELECT COUNT(*) FROM {$this->table} WHERE ip = ? AND date > ?", [substr($ip, 0, 45), $since]);
        if ((int) $count >= self::MAX_FAILURES) {
            throw new PublicApiProblem(429, 'too_many_attempts', "Trop d'échecs de connexion : réessayez dans quelques minutes.", headers: ['Retry-After' => (string) self::WINDOW]);
        }
    }

    public function record(string $ip): void
    {
        $now = $this->clock->now()->getTimestamp();
        $this->connection->executeStatement("DELETE FROM {$this->table} WHERE date < ?", [$now - self::WINDOW]);
        $this->connection->insert($this->table, ['ip' => substr($ip, 0, 45), 'date' => $now]);
    }

    public function forget(string $ip): void
    {
        $this->connection->delete($this->table, ['ip' => substr($ip, 0, 45)]);
    }
}
