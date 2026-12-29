<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Shared\Api\ApiProblem;
use App\Shared\Text\StoredText;

/** Un réglage modifiable : comment le lire dans la base et ce qu'il accepte. */
final readonly class Field
{
    /**
     * @param \Closure(?string): mixed $read  valeur montrée ; reçoit null si le réglage n'a jamais été enregistré
     * @param \Closure(mixed): ?string $write valeur à enregistrer, ou null si elle est refusée
     * @param string                   $error clé de traduction du refus
     */
    private function __construct(private \Closure $read, private \Closure $write, private string $error = 'invalid_parameters')
    {
    }

    public static function toggle(bool $default = false): self
    {
        return new self(
            static fn (?string $stored): bool => null === $stored ? $default : filter_var($stored, \FILTER_VALIDATE_BOOL),
            static fn (mixed $value): ?string => \is_bool($value) ? (string) (int) $value : null,
        );
    }

    public static function number(int $min, int $max = \PHP_INT_MAX, int $default = 0, string $error = 'invalid_parameters'): self
    {
        return new self(
            static fn (?string $stored): int => is_numeric($stored) ? (int) $stored : $default,
            static fn (mixed $value): ?string => \is_int($value) && $value >= $min && $value <= $max ? (string) $value : null,
            $error,
        );
    }

    /**
     * Une valeur parmi d'autres. La première remplace un réglage absent ou devenu impossible.
     *
     * @param non-empty-list<int|string> $choices
     */
    public static function choice(array $choices, int|string|null $default = null, string $error = 'invalid_parameters'): self
    {
        return new self(
            static function (?string $stored) use ($choices, $default): int|string {
                $found = array_search((string) $stored, array_map(strval(...), $choices), true);

                return false === $found ? $default ?? $choices[0] : $choices[$found];
            },
            static fn (mixed $value): ?string => \in_array($value, $choices, true) ? (string) $value : null,
            $error,
        );
    }

    /** @param ?\Closure(string): ?string $normalize corrige la saisie, ou renvoie null pour la refuser */
    public static function text(string $default = '', ?\Closure $normalize = null, string $error = 'invalid_parameters'): self
    {
        return new self(
            static fn (?string $stored): string => null === $stored ? $default : StoredText::decode($stored),
            static function (mixed $value) use ($normalize): ?string {
                $text = \is_string($value) ? trim($value) : null;
                if (null !== $text && null !== $normalize) {
                    $text = $normalize($text);
                }

                return null === $text ? null : StoredText::encode($text);
            },
            $error,
        );
    }

    /** Couleur « #RRVVBB ». Celles à trois chiffres sont développées : les navigateurs ne proposent pas les autres. */
    public static function color(string $default): self
    {
        $normalize = static fn (string $color): ?string => 1 === preg_match('/^#([0-9a-f]{3}){1,2}$/i', $color)
            ? (4 === \strlen($color) ? (string) preg_replace('/[0-9a-f]/i', '$0$0', $color) : $color)
            : null;

        return new self(
            static fn (?string $stored): string => $normalize($stored ?? '') ?? $default,
            static fn (mixed $value): ?string => \is_string($value) ? $normalize(trim($value)) : null,
        );
    }

    /**
     * Mot de passe : jamais montré. Vide, il est effacé.
     *
     * @param \Closure(string): string $encrypt
     */
    public static function secret(\Closure $encrypt): self
    {
        return new self(static fn (): null => null, static fn (mixed $value): ?string => \is_string($value) ? $encrypt($value) : null);
    }

    /** Texte mis en forme : nettoyé à l'affichage. */
    public static function html(): self
    {
        return new self(static fn (?string $stored): string => $stored ?? '', static fn (mixed $value): ?string => \is_string($value) ? trim($value) : null);
    }

    public function read(?string $stored): mixed
    {
        return ($this->read)($stored);
    }

    /** @throws ApiProblem si la valeur est refusée */
    public function write(mixed $value): string
    {
        return ($this->write)($value) ?? throw new ApiProblem(422, $this->error);
    }
}
