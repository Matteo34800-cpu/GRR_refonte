<?php

declare(strict_types=1);

namespace App\Localization;

use App\Settings\Settings;

/** Langues proposées aux utilisateurs. */
final readonly class Locales
{
    public const DEFAULT = 'fr-fr';

    private const NAMES = [
        'da-dk' => 'Dansk', 'de-de' => 'Deutsch', 'el-gr' => 'Ελληνικά', 'en-gb' => 'English', 'es-es' => 'Español',
        'fi-fi' => 'Suomi', 'fr-be' => 'Français (Belgique)', 'fr-ca' => 'Français (Canada)', 'fr-ch' => 'Français (Suisse)',
        'fr-fr' => 'Français', 'fr-lu' => 'Français (Luxembourg)', 'it-it' => 'Italiano', 'nl-nl' => 'Nederlands',
        'pl-pl' => 'Polski', 'pt-pt' => 'Português', 'sv-se' => 'Svenska',
    ];

    public function __construct(private Settings $settings)
    {
    }

    public static function exists(string $locale): bool
    {
        return isset(self::NAMES[$locale]);
    }

    /** Langue écrite autrement, comme « fr » ou « fr_FR ». */
    public static function match(string $locale): ?string
    {
        $code = strtolower(str_replace('_', '-', $locale));
        if (self::exists($code)) {
            return $code;
        }

        return self::exists("$code-$code") ? "$code-$code" : ['en' => 'en-gb', 'da' => 'da-dk', 'el' => 'el-gr', 'sv' => 'sv-se'][substr($code, 0, 2)] ?? null;
    }

    /** @return non-empty-list<string> */
    public static function codes(): array
    {
        return array_keys(self::NAMES);
    }

    /** @return list<array{code: string, name: string}> toutes les langues dans lesquelles GRR est traduit */
    public static function all(): array
    {
        return self::named(self::codes());
    }

    /** Langue demandée si elle existe, sinon celle du site. */
    public function orDefault(string $locale): string
    {
        return self::exists($locale) ? $locale : $this->default();
    }

    public function default(): string
    {
        $locale = $this->settings->string('default_language');

        return self::exists($locale) ? $locale : self::DEFAULT;
    }

    /** @return list<array{code: string, name: string}> */
    public function available(): array
    {
        $codes = preg_split('/[^a-z-]+/', $this->settings->string('langues_dispo'), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        $codes = array_values(array_unique(array_filter([...$codes, $this->default()], self::exists(...))));

        return self::named($codes);
    }

    /**
     * @param list<string> $codes
     *
     * @return list<array{code: string, name: string}>
     */
    private static function named(array $codes): array
    {
        return array_map(static fn (string $code): array => ['code' => $code, 'name' => self::NAMES[$code]], $codes);
    }
}
