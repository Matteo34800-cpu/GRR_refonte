<?php

declare(strict_types=1);

namespace App\Tests\Support;

use PHPUnit\Framework\Assert;

/** Compare une réponse de l'API v1 à ce que sa documentation annonce : mêmes champs, mêmes types. */
final readonly class DocumentedAnswers
{
    /** @param array<string, mixed> $documentation document OpenAPI */
    public function __construct(private array $documentation)
    {
    }

    public function check(string $method, string $path, int $status, string $content): void
    {
        $answers = $this->documentation['paths'][$path][strtolower($method)]['responses'] ?? [];
        $answer = $answers[$status] ?? ($status >= 400 ? $answers['default'] ?? null : null);
        Assert::assertNotNull($answer, "Réponse $status non documentée : $method $path");
        $schema = $this->resolve($answer)['content']['application/json']['schema'] ?? null;
        if (null === $schema) {
            Assert::assertSame('', $content, "Contenu non documenté : $method $path");

            return;
        }
        $this->compare(json_decode($content, flags: \JSON_THROW_ON_ERROR), $schema, "$method $path");
    }

    /** @param array<string, mixed> $schema */
    private function compare(mixed $value, array $schema, string $place): void
    {
        $schema = $this->resolve($schema);
        if (null === $value) {
            Assert::assertTrue($schema['nullable'] ?? false, "$place : nul non documenté");

            return;
        }
        Assert::assertContains($schema['type'] ?? null, self::types($value), "$place : type");
        if (isset($schema['enum'])) {
            Assert::assertContains($value, $schema['enum'], "$place : valeur");
        }
        if (\is_array($value)) {
            foreach ($value as $index => $item) {
                $this->compare($item, $schema['items'], "$place.$index");
            }
        }
        if ($value instanceof \stdClass && isset($schema['properties'])) {
            $fields = get_object_vars($value);
            Assert::assertSame([], array_diff(array_keys($fields), array_keys($schema['properties'])), "$place : champs non documentés");
            Assert::assertSame([], array_diff($schema['required'] ?? [], array_keys($fields)), "$place : champs annoncés mais absents");
            foreach ($fields as $name => $field) {
                $this->compare($field, $schema['properties'][$name], "$place.$name");
            }
        }
    }

    /** @return list<string> types OpenAPI qui conviennent à cette valeur */
    private static function types(mixed $value): array
    {
        return match (true) {
            \is_bool($value) => ['boolean'],
            \is_int($value) => ['integer', 'number'],
            \is_float($value) => ['number'],
            \is_string($value) => ['string'],
            \is_array($value) => ['array'],
            default => ['object'],
        };
    }

    /**
     * @param array<string, mixed> $element
     *
     * @return array<string, mixed>
     */
    private function resolve(array $element): array
    {
        if (!isset($element['$ref'])) {
            return $element;
        }
        $found = $this->documentation;
        foreach (explode('/', substr($element['$ref'], 2)) as $key) {
            $found = $found[$key] ?? Assert::fail("Référence inconnue : {$element['$ref']}");
        }

        return $this->resolve($found);
    }
}
