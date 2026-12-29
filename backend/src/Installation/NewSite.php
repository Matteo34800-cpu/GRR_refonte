<?php

declare(strict_types=1);

namespace App\Installation;

use App\Localization\Locales;
use Symfony\Component\Validator\Constraints as Assert;

/** Ce que l'assistant demande sur le nouveau GRR et son premier administrateur. */
final readonly class NewSite
{
    public const ADMINISTRATOR = 'ADMINISTRATEUR';

    public function __construct(
        #[Assert\Choice(callback: [Locales::class, 'codes'])]
        public string $locale,
        #[\SensitiveParameter]
        #[Assert\Length(min: 8, minMessage: 'mdp_erreur', charset: '8bit')]
        #[Assert\Expression('value not in [this.email, this.webmasterEmail, this.supportEmail]', message: 'mdp_erreur')]
        public string $password,
        public string $email = '',
        public string $company = '',
        public string $url = '',
        public string $webmasterEmail = '',
        public string $supportEmail = '',
        /** Vide pour garder celui du serveur. */
        #[Assert\Timezone]
        public string $timezone = '',
    ) {
    }
}
