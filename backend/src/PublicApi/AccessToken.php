<?php

declare(strict_types=1);

namespace App\PublicApi;

/** Jeton reconnu dans une requête. */
final readonly class AccessToken
{
    public function __construct(public int $id, public string $login, public int $expiresAt, public int $lastUsedAt)
    {
    }
}
