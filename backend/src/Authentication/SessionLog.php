<?php

declare(strict_types=1);

namespace App\Authentication;

use App\Settings\Settings;
use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use App\User\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;

/**
 * Journal des connexions (table « log »). Il fait aussi foi pour l'expiration : une session est ouverte tant que sa fin
 * n'est pas passée, et chaque requête repousse cette fin.
 */
final readonly class SessionLog
{
    private const START_KEY = 'session_log_start';
    private const RETENTION_DAYS = 365;

    private string $table;
    private string $people;

    public function __construct(private Connection $connection, private Settings $settings, Tables $tables)
    {
        $this->table = $tables->name('log');
        $this->people = $tables->name('utilisateurs');
    }

    public function open(User $user, Request $request): void
    {
        $session = $request->getSession();
        // Une session n'a pas d'identifiant avant d'être démarrée
        $session->start();
        $start = $this->connection->fetchOne('SELECT NOW()');
        // Deux connexions dans la même seconde, sur un double clic, ne font qu'une ligne
        $this->connection->executeStatement(
            "REPLACE INTO {$this->table} (LOGIN, START, SESSION_ID, REMOTE_ADDR, USER_AGENT, REFERER, AUTOCLOSE, END)
                VALUES (?, ?, ?, ?, ?, ?, '1', CAST(? AS DATETIME) + INTERVAL ? MINUTE)",
            [
                $user->getUserIdentifier(), $start, $session->getId(), (string) $request->getClientIp(),
                $this->header($request, 'User-Agent'), $this->header($request, 'Referer'), $start, $this->maxIdleMinutes(),
            ],
        );
        $session->set(self::START_KEY, $start);
        if ($user->isAdministrator()) {
            $this->connection->executeStatement("DELETE FROM {$this->table} WHERE START < NOW() - INTERVAL ? DAY", [self::RETENTION_DAYS]);
        }
    }

    /** Une application vient d'obtenir un jeton : la connexion est notée, mais n'ouvre pas de session. */
    public function recordApiLogin(User $user, Request $request): void
    {
        $this->connection->executeStatement(
            "INSERT INTO {$this->table} (LOGIN, START, SESSION_ID, REMOTE_ADDR, USER_AGENT, REFERER, AUTOCLOSE, END) VALUES (?, NOW(), ?, ?, ?, 'API REST', '0', NOW())",
            [$user->getUserIdentifier(), bin2hex(random_bytes(16)), (string) $request->getClientIp(), $this->header($request, 'User-Agent')],
        );
    }

    /** Repousse la fin de la session. Renvoie false si elle a déjà expiré. */
    public function extend(Request $request): bool
    {
        $session = $request->getSession();
        $key = [$session->getId(), $session->get(self::START_KEY)];
        $isOpen = $this->connection->fetchOne("SELECT 1 FROM {$this->table} WHERE SESSION_ID = ? AND START = ? AND END >= NOW()", $key);
        if (!$isOpen) {
            return false;
        }
        $this->connection->executeStatement(
            "UPDATE {$this->table} SET END = NOW() + INTERVAL ? MINUTE WHERE SESSION_ID = ? AND START = ?",
            [$this->maxIdleMinutes(), ...$key],
        );

        return true;
    }

    public function close(Request $request): void
    {
        $session = $request->getSession();
        $this->connection->executeStatement(
            "UPDATE {$this->table} SET AUTOCLOSE = '0', END = NOW() WHERE SESSION_ID = ? AND START = ?",
            [$session->getId(), $session->get(self::START_KEY)],
        );
    }

    public function countOpenSessions(): int
    {
        $count = $this->connection->fetchOne("SELECT COUNT(*) FROM {$this->table} WHERE END > NOW()");

        return is_numeric($count) ? (int) $count : 0;
    }

    /** @return list<array{login: string, start: string, isOpen: bool}> dernières connexions, toutes personnes confondues */
    public function latest(int $count): array
    {
        $rows = $this->connection->fetchAllAssociative("SELECT LOGIN, START, END > NOW() AS IS_OPEN FROM {$this->table} ORDER BY START DESC LIMIT $count");

        return array_map(static fn (array $row): array => ['login' => $row['LOGIN'], 'start' => $row['START'], 'isOpen' => (bool) $row['IS_OPEN']], $rows);
    }

    /**
     * Sessions d'une personne, la plus récente d'abord. Leur état : « open », « closed » par une déconnexion, ou « expired ».
     *
     * @return list<array{start: string, end: string, ip: string, userAgent: string, referer: string, state: string}>
     */
    public function sessionsOf(User $user): array
    {
        /** @var list<array<string, string>> $rows */
        $rows = $this->connection->fetchAllAssociative(
            "SELECT START, END, REMOTE_ADDR, USER_AGENT, REFERER, AUTOCLOSE, END > NOW() AS IS_OPEN FROM {$this->table} WHERE LOGIN = ? ORDER BY START DESC",
            [$user->getUserIdentifier()],
        );

        return array_map(self::session(...), $rows);
    }

    /** @return list<array{login: string, name: string, start: string, end: string, ip: string, userAgent: string, referer: string, state: string}> sessions de tous les comptes, la plus récente d'abord */
    public function all(): array
    {
        /** @var list<array<string, string>> $rows */
        $rows = $this->connection->fetchAllAssociative(<<<SQL
            SELECT session.*, session.END > NOW() AS IS_OPEN, person.nom, person.prenom
            FROM {$this->table} session JOIN {$this->people} person ON person.login = session.LOGIN
            ORDER BY session.START DESC
            SQL);

        return array_map(static fn (array $row): array => ['login' => $row['LOGIN'], 'name' => StoredText::decode($row['prenom'].' '.$row['nom']), ...self::session($row)], $rows);
    }

    /** @return list<array{login: string, name: string, email: string, isLocal: bool}> personnes connectées en ce moment */
    public function connected(): array
    {
        /** @var list<array<string, string>> $rows */
        $rows = $this->connection->fetchAllAssociative(<<<SQL
            SELECT login, nom, prenom, email, source FROM {$this->people}
            WHERE login IN (SELECT LOGIN FROM {$this->table} WHERE END > NOW()) ORDER BY login
            SQL);

        return array_map(static fn (array $row): array => [
            'login' => $row['login'],
            'name' => StoredText::decode($row['prenom'].' '.$row['nom']),
            'email' => $row['email'],
            'isLocal' => 'local' === $row['source'],
        ], $rows);
    }

    public function closeSession(string $sessionId): void
    {
        $this->connection->executeStatement("UPDATE {$this->table} SET AUTOCLOSE = '0', END = NOW() - INTERVAL 1 SECOND WHERE SESSION_ID = ? AND END >= NOW()", [$sessionId]);
    }

    /** Déconnecte une personne partout : sa prochaine action la ramènera à la page de connexion. */
    public function closeAllOf(string $login): void
    {
        $this->connection->executeStatement("UPDATE {$this->table} SET END = NOW() - INTERVAL 1 SECOND WHERE LOGIN = ? AND END >= NOW()", [$login]);
    }

    /**
     * @param array<string, string> $row
     *
     * @return array{start: string, end: string, ip: string, userAgent: string, referer: string, state: string}
     */
    private static function session(array $row): array
    {
        return [
            'start' => $row['START'],
            'end' => $row['END'],
            'ip' => $row['REMOTE_ADDR'],
            'userAgent' => StoredText::decode($row['USER_AGENT']),
            'referer' => StoredText::decode($row['REFERER']),
            'state' => $row['IS_OPEN'] ? 'open' : ($row['AUTOCLOSE'] ? 'expired' : 'closed'),
        ];
    }

    private function maxIdleMinutes(): int
    {
        $minutes = $this->settings->int('sessionMaxLength');

        return $minutes < 1 ? 30 : $minutes;
    }

    private function header(Request $request, string $name): string
    {
        return mb_strcut(StoredText::encode((string) $request->headers->get($name)), 0, 200);
    }
}
