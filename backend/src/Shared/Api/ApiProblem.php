<?php

declare(strict_types=1);

namespace App\Shared\Api;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** Refus à montrer à l'utilisateur : une clé de traduction, ses paramètres et au besoin des données qui l'expliquent. */
final class ApiProblem extends HttpException
{
    /**
     * @param array<string, string|int> $params
     * @param array<string, mixed>|null $details
     */
    public function __construct(int $status, string $translationKey, public readonly array $params = [], public readonly ?array $details = null)
    {
        parent::__construct($status, $translationKey);
    }
}
