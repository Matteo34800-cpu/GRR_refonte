<?php

declare(strict_types=1);

namespace App\Installation;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** « personnalisation/connect.inc.php », au même format que l'ancienne version : une installation existante garde le sien. */
final readonly class ConnectionFile
{
    private const HEADER = <<<'PHP'
        <?php
        // Écrit par l'installation de GRR : connexion à la base de données et clés propres à ce site.
        // $gx_cleSecrete chiffre les mots de passe enregistrés dans les réglages : ne pas la modifier.

        PHP;

    public function __construct(#[Autowire('%env(resolve:CONNECTION_FILE)%')] private string $path)
    {
    }

    public function name(): string
    {
        return basename($this->path);
    }

    public function directory(): string
    {
        return \dirname($this->path);
    }

    /** @return array{connection: ConnectionSettings, applicationSecret: string, encryptionKey: string}|null null si le fichier manque ou n'est pas rempli */
    public function read(): ?array
    {
        if (!is_file($this->path)) {
            return null;
        }
        $values = self::variables($this->path);
        $text = static fn (string $name): string => \is_scalar($values[$name] ?? null) ? (string) $values[$name] : '';
        if ('' === $text('dbDb') || '' === $text('dbUser')) {
            return null;
        }

        return [
            'connection' => new ConnectionSettings(
                $text('dbHost'),
                $text('dbUser'),
                $text('dbPass'),
                (int) $text('dbPort') ?: ConnectionSettings::DEFAULT_PORT,
                $text('dbDb'),
                $text('table_prefix') ?: ConnectionSettings::DEFAULT_PREFIX,
            ),
            'applicationSecret' => $text('appSecret'),
            'encryptionKey' => $text('gx_cleSecrete'),
        ];
    }

    /** Vérifie par une ouverture réelle : is_writable() n'est pas fiable chez tous les hébergeurs. */
    public function isWritable(): bool
    {
        $exists = is_file($this->path);
        $file = @fopen($this->path, 'a');
        if (false === $file) {
            return false;
        }
        fclose($file);
        if (!$exists) {
            unlink($this->path);
        }

        return true;
    }

    /** @throws \RuntimeException si le fichier n'a pas pu être écrit en entier */
    public function write(ConnectionSettings $settings): void
    {
        $content = self::HEADER;
        foreach ([
            'dbHost' => $settings->host,
            'dbDb' => $settings->database,
            'dbUser' => $settings->user,
            'dbPass' => $settings->password,
            'table_prefix' => $settings->tablePrefix,
            'dbPort' => $settings->port,
            'appSecret' => bin2hex(random_bytes(32)),
            'gx_cleSecrete' => bin2hex(random_bytes(32)),
        ] as $name => $value) {
            $content .= \sprintf("\$%s = %s;\n", $name, var_export($value, true));
        }

        $previous = is_file($this->path) ? (string) file_get_contents($this->path) : null;
        if (@file_put_contents($this->path, $content, \LOCK_EX) !== \strlen($content)) {
            null === $previous ? @unlink($this->path) : @file_put_contents($this->path, $previous, \LOCK_EX);
            throw new \RuntimeException(\sprintf('Le fichier « %s » n\'a pas pu être écrit.', $this->path));
        }
        if (\function_exists('opcache_invalidate')) {
            opcache_invalidate($this->path, true);
        }
    }

    /**
     * Le fichier est du code PHP, à part pour qu'il ne touche à aucune autre variable. Un texte après « ?> » ne doit pas être envoyé.
     *
     * @return array<string, mixed>
     */
    private static function variables(string $path): array
    {
        ob_start();
        try {
            return (static function () use ($path): array {
                include $path;

                return get_defined_vars();
            })();
        } finally {
            ob_end_clean();
        }
    }
}
