<?php

declare(strict_types=1);

namespace App\ExternalLogin\Ldap;

use App\ExternalLogin\ExternalPerson;
use App\ExternalLogin\LoginRefused;
use App\ExternalLogin\PasswordSource;
use App\Settings\Settings;
use App\User\UserStatus;
use Psr\Log\LoggerInterface;

/** Annuaire LDAP ou Active Directory. */
final readonly class Directory implements PasswordSource
{
    public function __construct(private LdapConfiguration $configuration, private LdapServer $server, private Settings $settings, private LdapGroups $groups, private LoggerInterface $logger)
    {
    }

    public static function getDefaultPriority(): int
    {
        return 10;
    }

    public function isActive(): bool
    {
        return '' !== $this->settings->string('ldap_statut') && $this->configuration->isAvailable() && null !== $this->configuration->access();
    }

    public function defaultStatus(): UserStatus
    {
        return UserStatus::tryFrom($this->settings->string('ldap_statut')) ?? UserStatus::Visitor;
    }

    public function recognize(string $login, #[\SensitiveParameter] string $password): ?ExternalPerson
    {
        $asPerson = static fn (LdapAccess $access): LdapAccess => new LdapAccess($access->address, $access->port, $login, $password, $access->usesTls);
        $access = $this->connect($asPerson);
        $person = null;
        $doubt = null;
        foreach ($this->searchedAttributes() as $attribute) {
            [$entry, $reason] = $this->find($access, $attribute, $login);
            $doubt ??= $reason;
            if (null !== $entry && $this->server->accepts($entry->dn, $password)) {
                $person = $entry;
                break;
            }
        }
        if (null === $person) {
            // Le mode diagnostic dit pourquoi la personne n'a pas été trouvée
            return null !== $doubt && $this->settings->bool('ActiveModeDiagnostic') ? throw new LoginRefused($doubt) : null;
        }
        $this->connect($asPerson);
        $this->groups->check($person, $login, $access);

        return $this->describe($person, $login);
    }

    /**
     * Fiche d'une personne déjà reconnue par un autre service.
     *
     * @throws LoginRefused si elle n'est pas dans un groupe autorisé
     */
    public function lookUp(string $login): ?ExternalPerson
    {
        $access = $this->connect();
        foreach ($this->searchedAttributes() as $attribute) {
            [$entry] = $this->find($access, $attribute, $login);
            if (null !== $entry) {
                $this->groups->check($entry, $login, $access);

                return $this->describe($entry, $login);
            }
        }

        return $this->groups->areRestricted() ? throw new LoginRefused('connexion_a_grr_non_autorisee') : null;
    }

    /** @param ?\Closure(LdapAccess): LdapAccess $otherwise autre compte à essayer si celui de GRR est refusé */
    private function connect(?\Closure $otherwise = null): LdapAccess
    {
        $access = $this->configuration->access() ?? throw new LoginRefused('echec_authentification_ldap');
        try {
            try {
                $this->server->connect($access);
            } catch (LdapFailure $failure) {
                if (null === $otherwise || LdapFailure::WRONG_ACCOUNT !== $failure->getMessage()) {
                    throw $failure;
                }
                $this->server->connect($otherwise($access));
            }
        } catch (LdapFailure $failure) {
            $this->logger->error('Annuaire LDAP indisponible.', ['cause' => $failure->getMessage()]);
            throw new LoginRefused('echec_authentification_ldap');
        }

        return $access;
    }

    /** @return array{?LdapEntry, ?string} la fiche, si elle est seule, ou la raison pour laquelle elle manque */
    private function find(LdapAccess $access, string $attribute, string $login): array
    {
        $filter = "($attribute=".ldap_escape($login, '', \LDAP_ESCAPE_FILTER).')';
        $entries = $this->server->search(
            $access->base,
            '' === $access->filter ? $filter : "(&$filter{$access->filter})",
            [...array_map($this->attribute(...), ['nom', 'prenom', 'email']), $this->groups->memberName()],
        );

        if (1 === \count($entries ?? [])) {
            return [$entries[0], null];
        }

        return [null, match ($entries) {
            null => 'ldap_chemin_invalide',
            [] => 'ldap_recherche_identifiant_aucun_resultats',
            default => 'ldap_doublon_identifiant',
        }];
    }

    private function describe(LdapEntry $entry, string $login): ExternalPerson
    {
        $name = static fn (string $name): string => mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1);

        return new ExternalPerson($login, $name($entry->first($this->attribute('nom'))), $name($entry->first($this->attribute('prenom'))), $entry->first($this->attribute('email')));
    }

    /** @return non-empty-list<string> */
    private function searchedAttributes(): array
    {
        return array_values(array_filter(explode('|', $this->settings->string('ldap_champ_recherche')))) ?: ['uid'];
    }

    private function attribute(string $name): string
    {
        return $this->settings->string("ldap_champ_$name") ?: ['nom' => 'sn', 'prenom' => 'givenname', 'email' => 'mail'][$name];
    }
}
