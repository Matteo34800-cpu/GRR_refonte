<?php

declare(strict_types=1);

namespace App\ApiDocumentation;

use OpenApi\Attributes as OA;

/** Réponse réussie de l'API v1 dans sa documentation : {"data": …}. Les schémas sont dans config/packages/nelmio_api_doc.yaml. */
#[\Attribute(\Attribute::TARGET_METHOD)]
final class Answer extends OA\Response
{
    /** @param ?string $meta schéma de « meta », pour les réponses qui en ont un */
    public function __construct(string $schema, string $description, bool $isList = false, ?string $meta = null, int $status = 200)
    {
        $data = $isList
            ? new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: self::reference($schema)))
            : new OA\Property(property: 'data', ref: self::reference($schema));
        $properties = null === $meta ? [$data] : [$data, new OA\Property(property: 'meta', ref: self::reference($meta))];

        parent::__construct(
            response: $status,
            description: $description,
            content: new OA\JsonContent(required: null === $meta ? ['data'] : ['data', 'meta'], properties: $properties, type: 'object'),
        );
    }

    private static function reference(string $schema): string
    {
        return "#/components/schemas/$schema";
    }
}
