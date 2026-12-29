<?php

declare(strict_types=1);

namespace App\Installation\Api;

use App\Installation\ConnectionSettings;
use Symfony\Component\Validator\Constraints as Assert;

/** Base choisie pour les tables de GRR, à créer au besoin. */
final readonly class DatabaseChoice
{
    public function __construct(
        #[Assert\Valid]
        #[Assert\When('this.isNew', [new Assert\Expression('this.hasSafeName()', message: 'nom_invalide')])]
        public ConnectionSettings $connection,
        public bool $isNew = false,
    ) {
    }

    public function hasSafeName(): bool
    {
        return 1 === preg_match(ConnectionSettings::SAFE_NAME, $this->connection->database);
    }
}
