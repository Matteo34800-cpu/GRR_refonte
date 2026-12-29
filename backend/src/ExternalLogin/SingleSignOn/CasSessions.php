<?php

declare(strict_types=1);

namespace App\ExternalLogin\SingleSignOn;

use App\Authentication\SessionLog;
use Psr\Cache\CacheItemPoolInterface;

/** Sessions ouvertes par un ticket CAS, pour les fermer quand la personne se déconnecte du serveur CAS. */
final readonly class CasSessions
{
    private const DURATION = 86400;

    public function __construct(private CacheItemPoolInterface $cache, private SessionLog $log)
    {
    }

    public function remember(string $ticket, string $sessionId): void
    {
        $this->cache->save($this->cache->getItem(self::key($ticket))->set($sessionId)->expiresAfter(self::DURATION));
    }

    public function close(string $ticket): void
    {
        $sessionId = $this->cache->getItem(self::key($ticket))->get();
        if (\is_string($sessionId)) {
            $this->log->closeSession($sessionId);
            $this->cache->deleteItem(self::key($ticket));
        }
    }

    private static function key(string $ticket): string
    {
        return 'cas_ticket.'.hash('sha256', $ticket);
    }
}
