<?php

declare(strict_types=1);

namespace App\ExternalLogin\Ldap;

use App\Settings\Settings;
use App\Shared\Security\SecretCipher;

/** Accès à l'annuaire, gardé dans les réglages. */
final readonly class LdapConfiguration
{
    public function __construct(private Settings $settings, private SecretCipher $cipher)
    {
    }

    /** PHP peut ne pas avoir l'extension « ldap ». */
    public function isAvailable(): bool
    {
        return \extension_loaded('ldap');
    }

    /** Nul tant que l'administrateur n'a pas suivi la configuration. */
    public function access(): ?LdapAccess
    {
        $address = $this->settings->text('ldap_adresse');

        return '' === $address ? null : new LdapAccess(
            $address,
            $this->settings->int('ldap_port', 389),
            $this->settings->text('ldap_login'),
            $this->cipher->decrypt($this->settings->string('ldap_pwd')),
            $this->settings->bool('ldap_tls'),
            $this->settings->text('ldap_base'),
            $this->settings->text('ldap_filter'),
        );
    }

    public function save(LdapAccess $access): void
    {
        $this->settings->writeTexts([
            'ldap_adresse' => $access->address,
            'ldap_port' => (string) $access->port,
            'ldap_login' => $access->login,
            'ldap_tls' => $access->usesTls ? '1' : '0',
            'ldap_base' => $access->base,
            'ldap_filter' => $access->filter,
        ]);
        $this->settings->write('ldap_pwd', $this->cipher->encrypt($access->password));
    }
}
