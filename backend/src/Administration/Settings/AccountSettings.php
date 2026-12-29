<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use App\User\UserRepository;

/** Ce que chacun peut changer dans son compte, et règles des mots de passe. */
final readonly class AccountSettings extends SettingsForm
{
    /** Tout le monde, tous sauf les visiteurs, les administrateurs. */
    private const AUDIENCES = [1, 2, 5];

    public function __construct(Settings $settings, private UserRepository $users)
    {
        parent::__construct($settings);
    }

    public function page(): AdminPage
    {
        return AdminPage::AccountSettings;
    }

    protected function fields(): array
    {
        return [
            ...array_fill_keys([
                'allow_users_modify_profil', 'allow_users_modify_email', 'allow_users_modify_telephone', 'allow_users_modify_mdp',
                'allow_users_modify_affichage', 'allow_users_modify_domaine', 'allow_users_modify_theme', 'allow_users_modify_langue',
            ], Field::choice(self::AUDIENCES, 2)),
            'mail_user_obligatoire' => Field::toggle(),
            'mail_user_unique' => Field::toggle(),
            'allow_my_connections' => Field::toggle(true),
            'allow_my_reservations' => Field::toggle(true),
            'pass_leng' => Field::number(min: 1, default: 8),
            'pass_nb_min' => Field::number(min: 0, default: 1),
            'pass_nb_maj' => Field::number(min: 0, default: 1),
            'pass_nb_ch' => Field::number(min: 0, default: 1),
            'pass_nb_sp' => Field::number(min: 0, default: 1),
            'pass_simple' => Field::toggle(),
            'pass_change_conditions' => Field::toggle(),
        ];
    }

    protected function check(array &$changes, User $user): array
    {
        if ('1' === ($changes['mail_user_unique'] ?? '') && $this->users->hasDuplicateEmails()) {
            throw new ApiProblem(422, 'mail_user_unique_error_admin');
        }
        $rule = fn (string $name): int => (int) ($changes[$name] ?? $this->settings->int($name));
        if ($rule('pass_leng') < $rule('pass_nb_min') + $rule('pass_nb_maj') + $rule('pass_nb_ch') + $rule('pass_nb_sp')) {
            throw new ApiProblem(422, 'pass_leng_error');
        }

        return [];
    }
}
