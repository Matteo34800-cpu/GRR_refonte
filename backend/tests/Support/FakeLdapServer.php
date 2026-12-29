<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\ExternalLogin\Ldap\LdapAccess;
use App\ExternalLogin\Ldap\LdapEntry;
use App\ExternalLogin\Ldap\LdapFailure;
use App\ExternalLogin\Ldap\LdapServer;

/** Annuaire en mémoire, où l'on ne cherche que par égalité avec le premier attribut du filtre. */
final class FakeLdapServer extends LdapServer
{
    public ?LdapAccess $access = null;
    public ?string $problem = null;
    /** @var list<LdapEntry> */
    public array $entries = [];

    public function connect(LdapAccess $access): void
    {
        $this->access = $access;
        if (null !== $this->problem) {
            throw new LdapFailure($this->problem);
        }
    }

    public function accepts(string $dn, #[\SensitiveParameter] string $password): bool
    {
        return "secret de $dn" === $password;
    }

    public function search(string $base, string $filter, array $attributes, int $limit = 0): ?array
    {
        if ('' === $base) {
            return null;
        }
        if (1 !== preg_match('/^\((?:&\()?(\w+)=([^)]*)\)/', $filter, $found)) {
            return [];
        }

        return array_values(array_filter($this->entries, static fn (LdapEntry $entry): bool => '*' === $found[2] || \in_array(strtolower($found[2]), array_map(strtolower(...), $entry->all($found[1])), true)));
    }

    public function paths(): array
    {
        return ['dc=lycee,dc=fr'];
    }
}
