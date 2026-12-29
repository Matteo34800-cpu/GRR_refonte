<?php

declare(strict_types=1);

namespace App\Authentication;

use App\Settings\Settings;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/**
 * Bloque un identifiant après plusieurs échecs, seulement depuis l'adresse d'où ils viennent :
 * un tiers ne peut pas bloquer l'utilisateur légitime.
 */
final readonly class LoginAttempts
{
    private string $table;

    public function __construct(
        private Connection $connection,
        private Settings $settings,
        private ClockInterface $clock,
        Tables $tables,
    ) {
        $this->table = $tables->name('connexion_echec');
    }

    public function blockMinutes(): int
    {
        return max(1, $this->settings->int('connexion_duree_blocage', 15));
    }

    public function isBlocked(string $ip, string $login): bool
    {
        $blockedUntil = $this->connection->fetchOne(
            "SELECT date_blocage FROM {$this->table} WHERE ip = ? AND login = ?",
            $this->key($ip, $login),
        );

        return $this->maxFailures() > 0 && is_numeric($blockedUntil) && (int) $blockedUntil > $this->now();
    }

    public function recordFailure(string $ip, string $login): void
    {
        $max = $this->maxFailures();
        if (0 === $max) {
            return;
        }
        $key = $this->key($ip, $login);
        $now = $this->now();
        $window = $this->blockMinutes() * 60;
        $this->connection->executeStatement("DELETE FROM {$this->table} WHERE date_dernier < ? AND date_blocage < ?", [$now - $window, $now]);
        $this->connection->executeStatement(
            "INSERT INTO {$this->table} (ip, login, nb, date_dernier, date_blocage) VALUES (?, ?, 1, ?, 0)
                ON DUPLICATE KEY UPDATE nb = LEAST(nb + 1, 1000), date_dernier = VALUES(date_dernier)",
            [...$key, $now],
        );
        $this->connection->executeStatement(
            "UPDATE {$this->table} SET nb = 0, date_blocage = ? WHERE ip = ? AND login = ? AND nb >= ?",
            [$now + $window, ...$key, $max],
        );
    }

    public function clear(string $ip, string $login): void
    {
        $this->connection->executeStatement("DELETE FROM {$this->table} WHERE ip = ? AND login = ?", $this->key($ip, $login));
    }

    /** Lève les blocages de ce compte, d'où que viennent les échecs. */
    public function forget(string $login): void
    {
        $this->connection->executeStatement("DELETE FROM {$this->table} WHERE login = ?", [$this->key('', $login)[1]]);
    }

    private function maxFailures(): int
    {
        return max(0, $this->settings->int('connexion_echecs_max', 5));
    }

    /** @return array{string, string} */
    private function key(string $ip, string $login): array
    {
        return [substr($ip, 0, 45), mb_strcut(strtoupper(trim($login)), 0, 190)];
    }

    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }
}
