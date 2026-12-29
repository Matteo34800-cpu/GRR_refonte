<?php

declare(strict_types=1);

namespace App\PublicApi;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** Refus expliqué à un programme : un code stable, un message pour le développeur et au besoin des détails. */
final class PublicApiProblem extends HttpException
{
    /**
     * @param array<string, mixed>  $details
     * @param array<string, string> $headers
     */
    public function __construct(int $status, public readonly string $errorCode, string $message, public readonly array $details = [], array $headers = [])
    {
        parent::__construct($status, $message, headers: $headers);
    }

    /** @param non-empty-array<string, mixed> $fields message pour chaque champ refusé */
    public static function invalid(string $message, array $fields): self
    {
        return new self(422, 'validation_failed', $message, ['fields' => $fields]);
    }

    public static function unauthenticated(string $code = 'unauthenticated', string $message = 'Authentification requise.'): self
    {
        return new self(401, $code, $message, headers: ['WWW-Authenticate' => 'Bearer realm="GRR"']);
    }

    public static function notFound(string $message): self
    {
        return new self(404, 'not_found', $message);
    }
}
