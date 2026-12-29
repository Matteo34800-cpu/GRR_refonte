<?php

declare(strict_types=1);

namespace App\Module;

/** Réglage d'un module. */
final readonly class ModuleField
{
    private function __construct(public string $kind, public string $label, public string $help, public string $default)
    {
    }

    public static function text(string $label, string $help = '', string $default = ''): self
    {
        return new self('text', $label, $help, $default);
    }

    public static function toggle(string $label, string $help = '', bool $default = false): self
    {
        return new self('toggle', $label, $help, $default ? '1' : '0');
    }

    /** Mot de passe ou clé : chiffré dans la base et jamais montré. */
    public static function secret(string $label, string $help = ''): self
    {
        return new self('secret', $label, $help, '');
    }

    public function isSecret(): bool
    {
        return 'secret' === $this->kind;
    }
}
