<?php

declare(strict_types=1);

namespace App\Authentication;

use App\Settings\Settings;

/** Exigences sur les mots de passe, réglées dans l'administration. */
final readonly class PasswordPolicy
{
    private const COMMON_PASSWORDS_FILE = __DIR__.'/../../../include/most_used_passwords.txt';
    private const GRR_PASSWORDS = [
        'devome', 'grr', 'mygrr', 'grradmin', 'grradmin123', 'grr123', 'admin', 'admin123',
        'administrateur', 'administrateur123', 'administrator', 'administrator123',
    ];

    public function __construct(private Settings $settings)
    {
    }

    public function accepts(#[\SensitiveParameter] string $password): bool
    {
        return \strlen($password) >= $this->settings->int('pass_leng')
            && preg_match_all('/[a-z]/', $password) >= $this->settings->int('pass_nb_min')
            && preg_match_all('/[A-Z]/', $password) >= $this->settings->int('pass_nb_maj')
            && preg_match_all('/[0-9]/', $password) >= $this->settings->int('pass_nb_ch')
            && preg_match_all('/[\W_]/', $password) >= $this->settings->int('pass_nb_sp')
            && !($this->settings->bool('pass_simple') && $this->isCommon($password));
    }

    private function isCommon(#[\SensitiveParameter] string $password): bool
    {
        $common = file(self::COMMON_PASSWORDS_FILE, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES) ?: [];
        $normalize = static fn (string $value): string => strtolower(trim($value));

        return \in_array(strtolower($password), array_map($normalize, [...$common, ...self::GRR_PASSWORDS]), true);
    }
}
