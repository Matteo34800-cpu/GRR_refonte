<?php

declare(strict_types=1);

namespace App\Authentication\TwoFactor;

use App\Settings\Settings;
use App\Shared\Database\Tables;
use App\User\User;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;

/** Appareils sur lesquels le code n'est plus demandé pendant quelque temps, reconnus par un cookie. */
final readonly class TrustedDevices
{
    private const COOKIE = 'grr_appareil';
    private const DEFAULT_DAYS = 30;
    private const MAX_DAYS = 365;
    private const SECONDS_PER_DAY = 86400;

    private string $table;

    public function __construct(private Connection $connection, private Settings $settings, private ClockInterface $clock, Tables $tables)
    {
        $this->table = $tables->name('double_auth_appareil');
    }

    /** 0 : aucun appareil n'est retenu. */
    public function trustDays(): int
    {
        $days = $this->settings->string('double_auth_confiance');

        return '' === $days ? self::DEFAULT_DAYS : max(0, min(self::MAX_DAYS, (int) $days));
    }

    public function isTrusted(User $user, Request $request): bool
    {
        $token = $request->cookies->getString(self::COOKIE);
        if ('' === $token || 0 === $this->trustDays()) {
            return false;
        }
        $now = $this->now();
        // La durée en vigueur s'applique aussi aux appareils déjà enregistrés
        $fingerprint = $this->connection->fetchOne(
            "SELECT empreinte FROM {$this->table} WHERE id = ? AND login = ? AND date_expiration > ? AND date_creation > ?",
            [hash('sha256', $token), $user->getUserIdentifier(), $now, $now - $this->trustDays() * self::SECONDS_PER_DAY],
        );

        return \is_string($fingerprint) && hash_equals($this->fingerprint($user), $fingerprint);
    }

    /** @return Cookie|null null si l'administrateur ne permet pas de faire confiance à un appareil */
    public function trust(User $user, Request $request): ?Cookie
    {
        if (0 === $this->trustDays()) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        $now = $this->now();
        $expires = $now + $this->trustDays() * self::SECONDS_PER_DAY;
        $this->connection->executeStatement("DELETE FROM {$this->table} WHERE date_expiration < ?", [$now]);
        $this->connection->insert($this->table, [
            'id' => hash('sha256', $token),
            'login' => $user->getUserIdentifier(),
            'empreinte' => $this->fingerprint($user),
            'date_creation' => $now,
            'date_expiration' => $expires,
            'ip' => substr((string) $request->getClientIp(), 0, 45),
            'navigateur' => mb_substr(mb_scrub((string) $request->headers->get('User-Agent')), 0, 200),
        ]);

        return Cookie::create(self::COOKIE, $token, $expires, secure: $request->isSecure());
    }

    /** @return list<array{since: string, until: string, ip: string, userAgent: string}> les plus récents d'abord */
    public function of(User $user): array
    {
        $rows = $this->connection->fetchAllAssociative(
            "SELECT date_creation, date_expiration, ip, navigateur FROM {$this->table} WHERE login = ? AND date_expiration > ? ORDER BY date_creation DESC",
            [$user->getUserIdentifier(), $this->now()],
        );
        $date = fn (mixed $timestamp): string => (new \DateTimeImmutable("@$timestamp"))->setTimezone($this->settings->timezone())->format('Y-m-d H:i');

        return array_map(static fn (array $row): array => [
            'since' => $date($row['date_creation']),
            'until' => $date($row['date_expiration']),
            'ip' => $row['ip'],
            'userAgent' => $row['navigateur'],
        ], $rows);
    }

    public function forget(User $user): void
    {
        $this->connection->delete($this->table, ['login' => $user->getUserIdentifier()]);
    }

    /** Dépend du mot de passe : en changer fait oublier tous les appareils. */
    private function fingerprint(User $user): string
    {
        return hash('sha256', 'grr-appareil|'.$user->getPassword());
    }

    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }
}
