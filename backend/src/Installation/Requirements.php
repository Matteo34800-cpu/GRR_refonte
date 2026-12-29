<?php

declare(strict_types=1);

namespace App\Installation;

/** Ce qu'il faut au serveur pour faire fonctionner GRR. */
final readonly class Requirements
{
    public const PHP = '8.3.0';
    public const MYSQL = '5.7.9';
    public const MARIADB = '10.4.3';
    public const EXTENSIONS = ['fileinfo', 'gd', 'mbstring', 'pdo_mysql', 'openssl', 'xml', 'dom', 'intl'];

    /** @param list<string> $folders où GRR écrit */
    public function __construct(private array $folders)
    {
    }

    /** @return list<array{name: string, isLoaded: bool}> */
    public function extensions(): array
    {
        return array_map(static fn (string $name): array => ['name' => $name, 'isLoaded' => \extension_loaded($name)], self::EXTENSIONS);
    }

    /** @return list<array{path: string, isWritable: bool}> un dossier absent est créé si c'est possible */
    public function folders(): array
    {
        return array_map(static function (string $path): array {
            if (!is_dir($path)) {
                @mkdir($path, 0o775, true);
            }

            return ['path' => realpath($path) ?: $path, 'isWritable' => is_writable($path)];
        }, $this->folders);
    }
}
