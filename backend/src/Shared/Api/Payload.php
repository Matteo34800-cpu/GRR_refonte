<?php

declare(strict_types=1);

namespace App\Shared\Api;

use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\Request;

/** Lit les données JSON d'une requête en vérifiant leur type. Une valeur mal formée est refusée, une valeur absente vaut son défaut. */
final readonly class Payload
{
    /** @param array<array-key, mixed> $values */
    private function __construct(private array $values)
    {
    }

    public static function of(Request $request): self
    {
        try {
            return new self($request->toArray());
        } catch (JsonException) {
            throw self::invalid();
        }
    }

    public function has(string $key): bool
    {
        return \array_key_exists($key, $this->values);
    }

    /** Valeur dont le type reste à vérifier. */
    public function raw(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->values[$key] ?? $default;

        return \is_string($value) ? trim($value) : throw self::invalid();
    }

    /** Mot de passe, tel que saisi : une espace au bord compte. */
    public function password(string $key = 'password'): string
    {
        $value = $this->values[$key] ?? '';

        return \is_string($value) ? $value : throw self::invalid();
    }

    public function optionalString(string $key): ?string
    {
        return isset($this->values[$key]) ? $this->string($key) : null;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->values[$key] ?? $default;

        return \is_int($value) ? $value : throw self::invalid();
    }

    public function optionalInt(string $key): ?int
    {
        return isset($this->values[$key]) ? $this->int($key) : null;
    }

    public function number(string $key): float
    {
        $value = $this->values[$key] ?? 0;

        return \is_int($value) || \is_float($value) ? (float) $value : throw self::invalid();
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->values[$key] ?? $default;

        return \is_bool($value) ? $value : throw self::invalid();
    }

    public function optionalBool(string $key): ?bool
    {
        return isset($this->values[$key]) ? $this->bool($key) : null;
    }

    /** @return list<int> sans doublon */
    public function ints(string $key): array
    {
        $values = $this->values[$key] ?? [];
        $ints = [];
        foreach (\is_array($values) ? $values : throw self::invalid() as $value) {
            $ints[] = \is_int($value) ? $value : throw self::invalid();
        }

        return array_values(array_unique($ints));
    }

    /** @return list<string> sans doublon */
    public function strings(string $key): array
    {
        return array_values(array_unique($this->stringsById($key)));
    }

    public function child(string $key): ?self
    {
        $value = $this->values[$key] ?? null;

        return null === $value ? null : new self(\is_array($value) ? $value : throw self::invalid());
    }

    /** @return array<int, string> textes rangés par identifiant */
    public function stringsById(string $key): array
    {
        $values = $this->values[$key] ?? [];
        $strings = [];
        foreach (\is_array($values) ? $values : throw self::invalid() as $id => $value) {
            $strings[(int) $id] = \is_string($value) ? trim($value) : throw self::invalid();
        }

        return $strings;
    }

    /** @return list<self> */
    public function children(string $key): array
    {
        $values = $this->values[$key] ?? [];

        return array_values(array_map(
            static fn (mixed $value): self => \is_array($value) ? new self($value) : throw self::invalid(),
            \is_array($values) ? $values : throw self::invalid(),
        ));
    }

    /** « AAAA-MM-JJ » */
    public function date(string $key, \DateTimeZone $timezone): ?\DateTimeImmutable
    {
        $value = $this->optionalString($key);
        if (null === $value || '' === $value) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);

        return $date && $date->format('Y-m-d') === $value ? $date : throw self::invalid();
    }

    private static function invalid(): ApiProblem
    {
        return new ApiProblem(400, 'invalid_parameters');
    }
}
