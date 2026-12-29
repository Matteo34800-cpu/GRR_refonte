<?php

declare(strict_types=1);

namespace App\Shared\Api;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** Refus à montrer à l'utilisateur : une clé de traduction et ses paramètres. */
final class ApiProblem extends HttpException
{
    /** @param array<string, string|int> $params */
    public function __construct(int $status, string $translationKey, public readonly array $params = [])
    {
        parent::__construct($status, $translationKey);
    }
}
