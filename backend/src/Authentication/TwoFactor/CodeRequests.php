<?php

declare(strict_types=1);

namespace App\Authentication\TwoFactor;

use App\Authentication\LoginAttempts;
use App\Localization\Locales;
use App\Mail\Mailer;
use App\Mail\MailTemplates;
use App\Shared\Api\ApiProblem;
use App\Shared\Database\Tables;
use App\User\User;
use App\User\UserRepository;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/**
 * Codes à usage unique envoyés par mail (table « double_auth_code »). Une demande est désignée par une clé secrète,
 * gardée dans la session. Les demandes restent une heure, pour limiter les envois et les essais de chaque compte.
 */
final readonly class CodeRequests
{
    public const CODE_LENGTH = 6;
    public const VALIDITY_MINUTES = 15;
    private const MAX_ATTEMPTS = 5;
    private const MAX_ATTEMPTS_PER_HOUR = 20;
    private const MAX_MAILS_PER_HOUR = 10;
    private const RESEND_DELAY = 60;
    private const HOUR = 3600;

    private string $table;

    public function __construct(
        private Connection $connection,
        private UserRepository $users,
        private TwoFactor $twoFactor,
        private LoginAttempts $loginAttempts,
        private MailTemplates $templates,
        private Mailer $mailer,
        private Locales $locales,
        private ClockInterface $clock,
        Tables $tables,
    ) {
        $this->table = $tables->name('double_auth_code');
    }

    /**
     * Envoie un premier code.
     *
     * @return string clé de la demande
     *
     * @throws ApiProblem si aucun code ne peut être envoyé
     */
    public function start(User $user): string
    {
        $now = $this->now();
        $this->connection->executeStatement("DELETE FROM {$this->table} WHERE date_creation < ?", [$now - self::HOUR]);
        if (!$this->twoFactor->canSendCodeTo($user)) {
            throw new ApiProblem(422, 'double_auth_impossible');
        }
        $this->refuseTooMany($user, 'essais', self::MAX_ATTEMPTS_PER_HOUR);
        $key = bin2hex(random_bytes(32));
        $this->connection->insert($this->table, [
            'id' => hash('sha256', $key),
            'login' => $user->getUserIdentifier(),
            'methode' => TwoFactor::MAIL,
            'date_creation' => $now,
            'date_expiration' => $now + self::VALIDITY_MINUTES * 60,
        ]);
        $this->sendCode($key, $user);

        return $key;
    }

    /** Le code précédent n'est plus valable. */
    public function resend(string $key): void
    {
        ['user' => $user, 'sentAt' => $sentAt] = $this->find($key) ?? throw self::expired();
        if ($sentAt > $this->now() - self::RESEND_DELAY) {
            throw new ApiProblem(422, 'double_auth_attente');
        }
        $this->sendCode($key, $user);
    }

    /** Personne qui attend un code, ou null si la demande a expiré ou a usé ses essais. */
    public function userOf(string $key): ?User
    {
        return $this->find($key)['user'] ?? null;
    }

    /**
     * Un bon code met fin à la demande.
     *
     * @throws ApiProblem si le code est refusé
     */
    public function verify(string $key, string $code, string $ip): User
    {
        ['user' => $user, 'hash' => $hash] = $this->find($key) ?? throw self::expired();
        $login = $user->getUserIdentifier();
        if ($this->loginAttempts->isBlocked($ip, $login)) {
            throw new ApiProblem(422, 'compte_bloque_echecs', ['%duree%' => $this->loginAttempts->blockMinutes()]);
        }
        $this->refuseTooMany($user, 'essais', self::MAX_ATTEMPTS_PER_HOUR);
        $id = hash('sha256', $key);
        // L'essai est compté avant la vérification : des requêtes simultanées ne dépassent pas la limite
        $isCounted = $this->connection->executeStatement(
            "UPDATE {$this->table} SET essais = essais + 1 WHERE id = ? AND essais < ? AND date_expiration > ?",
            [$id, self::MAX_ATTEMPTS, $this->now()],
        );
        if (!$isCounted) {
            throw self::expired();
        }
        if (!password_verify((string) preg_replace('/\s+/', '', $code), $hash)) {
            $this->loginAttempts->recordFailure($ip, $login);
            throw null === $this->find($key) ? self::expired() : new ApiProblem(422, 'double_auth_incorrect');
        }
        // Une seule requête peut consommer la demande
        if (!$this->connection->delete($this->table, ['id' => $id])) {
            throw self::expired();
        }

        return $user;
    }

    public function forget(User $user): void
    {
        $this->connection->delete($this->table, ['login' => $user->getUserIdentifier()]);
    }

    /** « al***@example.org » */
    public static function mask(string $email): string
    {
        $at = strrpos($email, '@');

        return false === $at ? '***' : mb_substr(substr($email, 0, $at), 0, $at > 3 ? 2 : 1).'***'.substr($email, $at);
    }

    private function sendCode(string $key, User $user): void
    {
        if (!$this->twoFactor->canSendCodeTo($user)) {
            throw new ApiProblem(422, 'double_auth_impossible');
        }
        $this->refuseTooMany($user, 'envois', self::MAX_MAILS_PER_HOUR);
        $code = str_pad((string) random_int(0, 10 ** self::CODE_LENGTH - 1), self::CODE_LENGTH, '0', \STR_PAD_LEFT);
        $now = $this->now();
        $this->connection->executeStatement(
            "UPDATE {$this->table} SET code_hash = ?, date_envoi = ?, date_expiration = ?, envois = envois + 1 WHERE id = ?",
            [password_hash($code, \PASSWORD_DEFAULT), $now, $now + self::VALIDITY_MINUTES * 60, hash('sha256', $key)],
        );
        $message = $this->templates->fill('doubleauth', $user->locale() ?: $this->locales->default(), [
            'code' => $code,
            'dureevalidite' => (string) self::VALIDITY_MINUTES,
            'identifiant' => $user->getUserIdentifier(),
            'nom' => $user->lastName(),
            'prenom' => $user->firstName(),
        ])?->withSecret($code);
        // Envoyé tout de suite, et non après la réponse : la personne doit savoir si le mail n'est pas parti
        if (null === $message || !$this->mailer->send($message, [$user->email()])) {
            throw new ApiProblem(422, 'double_auth_envoi_erreur');
        }
    }

    /** @return array{user: User, hash: string, sentAt: int}|null */
    private function find(string $key): ?array
    {
        /** @var array{login: string, code_hash: string, date_envoi: int}|false $row */
        $row = $this->connection->fetchAssociative(
            "SELECT login, code_hash, date_envoi FROM {$this->table} WHERE id = ? AND date_expiration > ? AND essais < ?",
            [hash('sha256', $key), $this->now(), self::MAX_ATTEMPTS],
        );
        $user = $row ? $this->users->findOneBy(['login' => $row['login']]) : null;

        return $row && $user?->isActive() ? ['user' => $user, 'hash' => $row['code_hash'], 'sentAt' => (int) $row['date_envoi']] : null;
    }

    /** @param 'essais'|'envois' $column */
    private function refuseTooMany(User $user, string $column, int $max): void
    {
        $count = $this->connection->fetchOne(
            "SELECT SUM($column) FROM {$this->table} WHERE login = ? AND date_creation > ?",
            [$user->getUserIdentifier(), $this->now() - self::HOUR],
        );
        if ((int) $count >= $max) {
            throw new ApiProblem(422, 'double_auth_trop_demandes');
        }
    }

    private static function expired(): ApiProblem
    {
        return new ApiProblem(410, 'double_auth_expire');
    }

    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }
}
