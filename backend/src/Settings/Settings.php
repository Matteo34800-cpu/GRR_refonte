<?php

declare(strict_types=1);

namespace App\Settings;

use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use Doctrine\DBAL\Connection;
use Symfony\Contracts\Service\ResetInterface;

/** Réglages de l'application (table « setting »), lus une seule fois par requête. */
final class Settings implements ResetInterface
{
    /** @var array<string, string>|null */
    private ?array $values = null;

    public function __construct(
        private readonly Connection $connection,
        private readonly Tables $tables,
    ) {
    }

    /** Faux si le réglage n'a jamais été enregistré. */
    public function has(string $name): bool
    {
        return isset($this->all()[$name]);
    }

    public function string(string $name, string $default = ''): string
    {
        return $this->all()[$name] ?? $default;
    }

    /** Texte saisi dans l'administration, enregistré échappé. */
    public function text(string $name, string $default = ''): string
    {
        return StoredText::decode($this->string($name, $default));
    }

    public function int(string $name, int $default = 0): int
    {
        $value = $this->string($name);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function bool(string $name, bool $default = false): bool
    {
        return 1 === $this->int($name, $default ? 1 : 0);
    }

    public function timezone(): \DateTimeZone
    {
        $name = $this->string('fuseau_horaire');

        return new \DateTimeZone(\in_array($name, \DateTimeZone::listIdentifiers(), true) ? $name : date_default_timezone_get());
    }

    public function mailEnabled(): bool
    {
        return !\in_array($this->string('grr_mail_method'), ['', 'bloque'], true);
    }

    /** Adresse publique de GRR, pour les liens envoyés par mail. */
    public function siteUrl(string $path = ''): string
    {
        $url = $this->string('grr_url');

        return '' === $url ? '' : rtrim($url, '/').'/'.$path;
    }

    public function write(string $name, string $value): void
    {
        $this->connection->executeStatement(\sprintf('REPLACE INTO %s (NAME, VALUE) VALUES (?, ?)', $this->tables->name('setting')), [$name, $value]);
        $this->reset();
    }

    /** @param array<string, string> $values par nom */
    public function writeAll(array $values): void
    {
        $this->connection->transactional(function () use ($values): void {
            foreach ($values as $name => $value) {
                $this->write($name, $value);
            }
        });
    }

    /** @param array<string, string> $values textes non échappés, par nom */
    public function writeTexts(array $values): void
    {
        $this->writeAll(array_map(StoredText::encode(...), $values));
    }

    /** Garde la valeur déjà enregistrée par une autre requête au même moment. */
    public function writeOnce(string $name, string $value): void
    {
        $this->connection->executeStatement(\sprintf('INSERT IGNORE INTO %s (NAME, VALUE) VALUES (?, ?)', $this->tables->name('setting')), [$name, $value]);
        $this->reset();
    }

    public function remove(string $name): void
    {
        $this->connection->delete($this->tables->name('setting'), ['NAME' => $name]);
        $this->reset();
    }

    public function reset(): void
    {
        $this->values = null;
    }

    /** @return array<string, string> */
    private function all(): array
    {
        if (null === $this->values) {
            $this->values = [];
            $rows = $this->connection->fetchAllKeyValue(\sprintf('SELECT NAME, VALUE FROM %s', $this->tables->name('setting')));
            foreach ($rows as $name => $value) {
                $this->values[(string) $name] = \is_scalar($value) ? (string) $value : '';
            }
        }

        return $this->values;
    }
}
