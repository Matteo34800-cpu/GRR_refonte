<?php

declare(strict_types=1);

namespace App\Account\Api;

use App\Authentication\AcceptablePassword;
use Symfony\Component\Validator\Constraints as Assert;

/** Demande de création de compte. */
final readonly class AccountRequestForm
{
    public function __construct(
        #[Assert\NotBlank(message: 'champ_obligatoire')]
        public string $lastName,
        #[Assert\NotBlank(message: 'champ_obligatoire')]
        public string $firstName,
        #[Assert\NotBlank(message: 'admin_import_err_email')]
        #[Assert\Email(message: 'admin_import_err_email')]
        #[Assert\Length(max: 100, maxMessage: 'admin_import_err_email')]
        public string $email,
        #[AcceptablePassword]
        #[\SensitiveParameter]
        public string $password,
        #[Assert\Regex('/^[0-9 +().\-]{6,14}$/', message: 'Numéro de téléphone invalide')]
        public string $phone = '',
        public string $comment = '',
        public string $captcha = '',
        public string $locale = '',
    ) {
    }
}
