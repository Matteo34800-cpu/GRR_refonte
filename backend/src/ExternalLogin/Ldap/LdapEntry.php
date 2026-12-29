<?php

declare(strict_types=1);

namespace App\ExternalLogin\Ldap;

/** Une fiche de l'annuaire. */
final readonly class LdapEntry
{
    /** @param array<string, list<string>> $attributes par nom en minuscules */
    public function __construct(public string $dn, private array $attributes)
    {
    }

    public function first(string $attribute): string
    {
        return $this->all($attribute)[0] ?? '';
    }

    /** @return list<string> */
    public function all(string $attribute): array
    {
        return $this->attributes[strtolower($attribute)] ?? [];
    }
}
