<?php

declare(strict_types=1);

namespace App\Installation;

use Symfony\Component\Validator\Constraints as Assert;

/** Comment joindre la base : ce que contient « connect.inc.php ». */
final readonly class ConnectionSettings
{
    public const DEFAULT_PORT = 3306;
    public const DEFAULT_PREFIX = 'grr';
    public const SAFE_NAME = '/^[A-Za-z0-9_]+$/D';

    public function __construct(
        public string $host,
        public string $user,
        #[\SensitiveParameter]
        public string $password = '',
        #[Assert\Range(min: 1, max: 65535)]
        public int $port = self::DEFAULT_PORT,
        public string $database = '',
        /** Fait partie des requêtes, où il ne peut pas être un paramètre. */
        #[Assert\Regex(self::SAFE_NAME, message: 'nom_invalide')]
        public string $tablePrefix = self::DEFAULT_PREFIX,
    ) {
    }

    public function withoutDatabase(): self
    {
        return new self($this->host, $this->user, $this->password, $this->port, '', $this->tablePrefix);
    }

    public function withHost(string $host): self
    {
        return new self($host, $this->user, $this->password, $this->port, $this->database, $this->tablePrefix);
    }

    /** Adresse au format de Doctrine. */
    public function url(): string
    {
        return \sprintf(
            'mysql://%s:%s@%s:%d/%s?charset=utf8mb4',
            rawurlencode($this->user),
            rawurlencode($this->password),
            rawurlencode($this->host),
            $this->port,
            rawurlencode($this->database),
        );
    }
}
