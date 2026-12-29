<?php

declare(strict_types=1);

namespace App\Mail;

use App\Localization\Locales;
use App\Settings\Settings;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Symfony\Component\Yaml\Yaml;

/** Modèles de mails : ceux que l'administrateur a modifiés (table « page »), sinon ceux de config/mails. */
final readonly class MailTemplates
{
    private const DEFAULTS = __DIR__.'/../../config/mails/%s.yaml';

    public function __construct(private Connection $connection, private Tables $tables, private Locales $locales, private Settings $settings)
    {
    }

    /**
     * @param array<string, string|HtmlValue> $values par code, sans les « % »
     *
     * @return MailMessage|null null si ce modèle n'existe pas
     */
    public function fill(string $template, string $locale, array $values): ?MailMessage
    {
        $found = $this->find($template, $locale);
        if (null === $found) {
            return null;
        }
        $values = [...$this->siteValues(), ...$values];
        $texts = array_map(self::line(...), $values);

        return new MailMessage($template, $locale, self::replace($found['subject'], $texts), self::replace($found['body'], array_map(HtmlValue::of(...), $values)));
    }

    /** Ajoute l'en-tête et le pied. Vidés par l'administrateur, ils ne sont pas repris d'une autre langue. */
    public function frame(MailMessage $message, HtmlValue $unsubscribeLink): string
    {
        $parts = [];
        foreach (['entete', 'pied'] as $name) {
            $html = ($this->stored($name, $message->locale) ?? $this->find($name, $message->locale))['body'] ?? '';
            $parts[] = self::isEmpty($html) ? '' : $html;
        }
        $values = [...$this->siteValues(), 'liendesinscription' => $unsubscribeLink];

        return self::replace($parts[0].'%message%'.$parts[1], [...array_map(HtmlValue::of(...), $values), 'message' => $message->html]);
    }

    /** @return array{subject: string, body: string}|null */
    private function find(string $template, string $locale): ?array
    {
        $language = substr($locale, 0, 2);
        foreach (array_unique([$locale, "$language-$language", $this->locales->default(), Locales::DEFAULT]) as $candidate) {
            $stored = $this->stored($template, $candidate);
            if (null !== $stored && !self::isEmpty($stored['body'])) {
                return $stored;
            }
            $default = $this->defaults($candidate)[$template] ?? null;
            if (null !== $default) {
                return ['subject' => $default['subject'] ?? '', 'body' => $default['body']];
            }
        }

        return null;
    }

    /** @return array{subject: string, body: string}|null */
    private function stored(string $template, string $locale): ?array
    {
        $row = $this->connection->fetchAssociative(
            \sprintf('SELECT titre, valeur FROM %s WHERE nom = ?', $this->tables->name('page')),
            ["mails_{$template}_$locale"],
        );

        return $row ? ['subject' => $row['titre'], 'body' => $row['valeur']] : null;
    }

    /** @return array<string, array{subject?: string, body: string}> */
    private function defaults(string $locale): array
    {
        $file = \sprintf(self::DEFAULTS, $locale);

        return is_file($file) ? Yaml::parseFile($file) : [];
    }

    /** @return array<string, string> */
    private function siteValues(): array
    {
        return [
            'nomdusite' => $this->settings->string('title_home_page'),
            'nometablissement' => $this->settings->string('company'),
            'urlgrr' => $this->settings->siteUrl(),
            'webmasteremail' => $this->settings->string('webmaster_email'),
        ];
    }

    /** @param array<string, string> $values */
    private static function replace(string $text, array $values): string
    {
        return strtr($text, array_combine(array_map(static fn (string $code): string => "%$code%", array_keys($values)), $values));
    }

    /** Un titre n'a ni balise ni retour à la ligne. */
    private static function line(string|HtmlValue $value): string
    {
        $text = $value instanceof HtmlValue ? html_entity_decode(strip_tags($value->html), \ENT_QUOTES) : $value;

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    private static function isEmpty(string $html): bool
    {
        return '' === trim(strip_tags($html, '<img>'));
    }
}
