<?php

declare(strict_types=1);

namespace App\Installation;

use Symfony\Component\DependencyInjection\EnvVarLoaderInterface;

/** Lit la configuration dans le fichier de connexion quand les variables d'environnement ne la donnent pas. */
final readonly class ConnectionFileVariables implements EnvVarLoaderInterface
{
    public function __construct(private ConnectionFile $file)
    {
    }

    public function loadEnvVars(): array
    {
        $values = $this->file->read();
        if (null === $values) {
            return ['TABLE_PREFIX' => ConnectionSettings::DEFAULT_PREFIX];
        }

        return [
            'DATABASE_URL' => $values['connection']->url(),
            'TABLE_PREFIX' => $values['connection']->tablePrefix,
            'APP_SECRET' => $values['applicationSecret'],
            'SECRET_KEY' => $values['encryptionKey'],
        ];
    }
}
