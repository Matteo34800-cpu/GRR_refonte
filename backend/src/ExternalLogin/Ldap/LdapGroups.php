<?php

declare(strict_types=1);

namespace App\ExternalLogin\Ldap;

use App\ExternalLogin\LoginRefused;
use App\Settings\Settings;

/** Groupes de l'annuaire dont les membres peuvent se connecter. */
final readonly class LdapGroups
{
    /**
     * @param string $base       chemin des groupes ; vide pour celui de l'annuaire
     * @param string $filter     condition qui les distingue
     * @param string $members    attribut qui liste leurs membres
     * @param string $memberName ce qui y désigne une personne : un attribut de sa fiche, ou « dn »
     */
    public function __construct(private Settings $settings, private LdapServer $server, private string $base, private string $filter, private string $members, private string $memberName)
    {
    }

    public function memberName(): string
    {
        return $this->memberName;
    }

    public function areRestricted(): bool
    {
        return [] !== $this->allowed();
    }

    /** @throws LoginRefused si la personne n'est dans aucun groupe autorisé */
    public function check(LdapEntry $person, string $login, LdapAccess $access): void
    {
        if (!$this->areRestricted()) {
            return;
        }
        $member = 'dn' === $this->memberName ? $person->dn : ($person->first($this->memberName) ?: $login);
        foreach ($this->allowed() as $group) {
            $found = $this->server->search($this->base ?: $access->base, '(&(cn='.ldap_escape($group, '', \LDAP_ESCAPE_FILTER)."){$this->filter})", [$this->members]);
            if (1 === \count($found ?? []) && \in_array(strtolower($member), array_map(strtolower(...), $found[0]->all($this->members)), true)) {
                return;
            }
        }
        throw new LoginRefused('connexion_a_grr_non_autorisee');
    }

    /** @return list<string> vide si tout le monde peut se connecter */
    private function allowed(): array
    {
        return array_values(array_filter(array_map(trim(...), explode(';', $this->settings->text('se3_liste_groupes_autorises')))));
    }
}
