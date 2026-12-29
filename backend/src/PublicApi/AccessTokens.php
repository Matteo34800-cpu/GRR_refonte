<?php

declare(strict_types=1);

namespace App\PublicApi;

use App\Settings\Settings;
use App\Shared\Database\Tables;
use App\User\User;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/**
 * Jetons par lesquels d'autres applications agissent au nom d'une personne. Seule leur empreinte est enregistrée :
 * lire la base ne permet pas de s'en servir. Changer de mot de passe annule les jetons de la personne.
 */
final readonly class AccessTokens
{
    private const PREFIX = 'grr_';
    private const DEFAULT_DAYS = 30;
    private const MAX_DAYS = 365;
    /** La date de dernière utilisation n'est pas réécrite à chaque requête. */
    private const TOUCH_INTERVAL = 300;

    private string $table;
    private string $people;

    public function __construct(private Connection $connection, private Settings $settings, private ClockInterface $clock, Tables $tables)
    {
        $this->table = $tables->name('api_token');
        $this->people = $tables->name('utilisateurs');
    }

    /** @return array{token: string, expiresAt: int} le jeton ne pourra plus être relu ensuite */
    public function issue(User $user, string $deviceName, string $ip): array
    {
        $now = $this->now();
        $this->connection->executeStatement("DELETE FROM {$this->table} WHERE date_expiration < ?", [$now]);
        $token = self::PREFIX.bin2hex(random_bytes(32));
        $expiresAt = $now + $this->lifetimeDays() * 86400;
        $login = $user->getUserIdentifier();
        $this->connection->insert($this->table, [
            'login' => $login,
            'token_hash' => self::hash($token),
            'empreinte' => self::fingerprint($login, $this->storedPassword($login)),
            'nom' => mb_substr($deviceName, 0, 100),
            'date_creation' => $now,
            'date_utilisation' => $now,
            'date_expiration' => $expiresAt,
            'ip' => substr($ip, 0, 45),
        ]);

        return ['token' => $token, 'expiresAt' => $expiresAt];
    }

    public function find(string $token): ?AccessToken
    {
        if (!preg_match('/^'.self::PREFIX.'[0-9a-f]{64}$/', $token)) {
            return null;
        }
        /** @var array{id: int, login: string, empreinte: string, date_expiration: int, date_utilisation: int}|false $row */
        $row = $this->connection->fetchAssociative(
            "SELECT id, login, empreinte, date_expiration, date_utilisation FROM {$this->table} WHERE token_hash = ? AND date_expiration > ?",
            [self::hash($token), $this->now()],
        );
        if (!$row) {
            return null;
        }
        if (!hash_equals($row['empreinte'], self::fingerprint($row['login'], $this->storedPassword($row['login'])))) {
            $this->revoke((int) $row['id']);

            return null;
        }

        return new AccessToken((int) $row['id'], $row['login'], (int) $row['date_expiration'], (int) $row['date_utilisation']);
    }

    public function touch(AccessToken $token): void
    {
        if ($this->now() - $token->lastUsedAt >= self::TOUCH_INTERVAL) {
            $this->connection->update($this->table, ['date_utilisation' => $this->now()], ['id' => $token->id]);
        }
    }

    public function revoke(int $id): void
    {
        $this->connection->delete($this->table, ['id' => $id]);
    }

    /** @return int nombre de jetons annulés */
    public function revokeAllOf(User $user): int
    {
        return (int) $this->connection->delete($this->table, ['login' => $user->getUserIdentifier()]);
    }

    public function countActive(): int
    {
        return (int) $this->connection->fetchOne("SELECT COUNT(*) FROM {$this->table} WHERE date_expiration > ?", [$this->now()]);
    }

    /** Toutes les applications devront se reconnecter. */
    public function revokeAll(): void
    {
        $this->connection->executeStatement("DELETE FROM {$this->table}");
    }

    private function lifetimeDays(): int
    {
        $days = $this->settings->int('api_token_duree');

        return $days < 1 ? self::DEFAULT_DAYS : min($days, self::MAX_DAYS);
    }

    /** Relu en base : le compte chargé peut dater d'avant un changement de mot de passe. */
    private function storedPassword(string $login): string
    {
        return (string) $this->connection->fetchOne("SELECT password FROM {$this->people} WHERE login = ?", [$login]);
    }

    /** Même calcul que l'ancienne version : ses jetons restent valables. */
    private static function fingerprint(string $login, string $password): string
    {
        return hash('sha256', "grr-api|$login|$password");
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }
}
