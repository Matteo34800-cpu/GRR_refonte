<?php

declare(strict_types=1);

namespace App\Import;

use App\Access\GroupRepository;
use App\Account\Accounts;
use App\Authentication\PasswordHasher;
use App\Authentication\PasswordPolicy;
use App\Shared\Api\ApiProblem;
use App\User\User;
use App\User\UserDetails;
use App\User\UserRepository;
use App\User\UserStatus;

final readonly class UserImporter extends RowImporter
{
    private const LOGIN = '/^[A-Za-z0-9_@.\-]{1,40}$/';
    private const NAME_LENGTH = 30;
    private const EMAIL_LENGTH = 100;
    private const PASSWORD_LENGTH = 184;

    public function __construct(private UserRepository $users, private GroupRepository $groups, private Accounts $accounts, private PasswordPolicy $passwords, private PasswordHasher $hasher)
    {
    }

    public function type(): string
    {
        return 'utilisateurs';
    }

    public function fields(): array
    {
        return [
            new ImportField('user_identifiant', isRequired: true, isUnique: true),
            new ImportField('user_nom', isRequired: true),
            new ImportField('user_prenom', isRequired: true),
            new ImportField('user_statut', isRequired: true),
            new ImportField('user_email'),
            new ImportField('user_mot_de_passe'),
            new ImportField('user_authentification'),
            new ImportField('user_actif'),
            new ImportField('user_changement_mdp'),
            new ImportField('user_groupes', isMultiple: true),
            new ImportField('user_desactiver_mails'),
            new ImportField('user_commentaire'),
        ];
    }

    public function formats(): array
    {
        return parent::formats() + ['elycee' => [null, null, null, 'user_statut', 'user_prenom', 'user_nom', 'user_identifiant', 'user_mot_de_passe']];
    }

    /** Un statut inconnu donne les droits les plus faibles. */
    public function normalize(array $row): array
    {
        if (isset($row['user_statut'])) {
            $row['user_statut'] = (UserStatus::tryFrom(strtolower($row['user_statut'])) ?? UserStatus::Visitor)->value;
        }

        return $row;
    }

    public function checkField(string $field, array $row, ImportContext $context): void
    {
        $value = $row[$field];
        match ($field) {
            'user_identifiant' => 1 === preg_match(self::LOGIN, $value) ?: throw new ApiProblem(422, 'admin_import_err_identifiant'),
            'user_nom', 'user_prenom' => self::checkLength($value, self::NAME_LENGTH),
            'user_email' => '' === $value || (\strlen($value) <= self::EMAIL_LENGTH && false !== filter_var($value, \FILTER_VALIDATE_EMAIL)) ?: throw new ApiProblem(422, 'admin_import_err_email'),
            'user_mot_de_passe' => $this->checkPassword($value, strtolower($row['user_authentification'] ?? '')),
            'user_authentification' => self::checkChoice($value, ['local', 'ext']),
            'user_actif' => self::checkChoice($value, ['actif', 'inactif']),
            'user_changement_mdp', 'user_desactiver_mails' => self::checkChoice($value, ['0', '1']),
            'user_groupes' => $this->groupIds($value, $context),
            default => null,
        };
    }

    /** Un nouveau compte a besoin d'un mot de passe pour servir. */
    public function checkRow(array $row, ImportContext $context): void
    {
        $user = $this->find($row);
        if ($this->details($row, $user)->isLocal && '' === ($row['user_mot_de_passe'] ?? '') && '' === (string) $user?->getPassword()) {
            throw new ApiProblem(422, 'passwd_error');
        }
    }

    public function exists(array $row): bool
    {
        return null !== $this->find($row);
    }

    protected function save(array $row, ImportContext $context): void
    {
        $user = $this->find($row);
        $details = $this->details($row, $user);
        $password = $row['user_mot_de_passe'] ?? '';
        $hash = '' === $password || !$details->isLocal ? null : $this->hasher->hash($password);
        $groups = isset($row['user_groupes']) ? $this->groupIds($row['user_groupes'], $context) : (null === $user ? [] : $this->groups->idsOf($user));
        if (null === $user) {
            $this->accounts->create($row['user_identifiant'], $details, $groups, $hash, $context->user);
        } else {
            $this->accounts->update($user, $details, $groups, $hash, $context->user);
        }
    }

    /**
     * Les colonnes absentes du fichier laissent le compte comme il est.
     *
     * @param array<string, string> $row
     */
    private function details(array $row, ?User $user): UserDetails
    {
        $known = $user?->details() ?? new UserDetails();
        $flag = static fn (string $field, string $yes, bool $default): bool => isset($row[$field]) ? $yes === strtolower($row[$field]) : $default;

        return new UserDetails(
            lastName: $row['user_nom'],
            firstName: $row['user_prenom'],
            email: $row['user_email'] ?? $known->email,
            mobilePhone: $known->mobilePhone,
            landlinePhone: $known->landlinePhone,
            status: UserStatus::from($row['user_statut']),
            isActive: $flag('user_actif', 'actif', $known->isActive),
            isLocal: $flag('user_authentification', 'local', $known->isLocal),
            mustChangePassword: $flag('user_changement_mdp', '1', $known->mustChangePassword),
            refusesMails: $flag('user_desactiver_mails', '1', $known->refusesMails),
            comment: $row['user_commentaire'] ?? $known->comment,
            preferences: $known->preferences,
        );
    }

    /** Les exigences ne valent que si le fichier dit que GRR vérifie ce mot de passe. */
    private function checkPassword(#[\SensitiveParameter] string $password, string $source): void
    {
        if ('local' !== $source) {
            return;
        }
        self::checkLength($password, self::PASSWORD_LENGTH);
        if ('' !== $password && !$this->passwords->accepts($password)) {
            throw new ApiProblem(422, 'admin_import_err_mot_de_passe');
        }
    }

    /** @return list<int> */
    private function groupIds(string $names, ImportContext $context): array
    {
        return array_map(fn (string $name): int => $this->groups->named($name)?->id() ?? throw new ApiProblem(422, 'admin_import_err_groupe_introuvable', ['%nom%' => $name]), $context->split($names));
    }

    /** @param array<string, string> $row */
    private function find(array $row): ?User
    {
        return $this->users->find(strtoupper($row['user_identifiant']));
    }
}
