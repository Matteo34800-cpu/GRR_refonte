<?php

declare(strict_types=1);

namespace App\Account;

use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use App\User\UserRepository;

final readonly class EmailPolicy
{
    private const MAX_LENGTH = 100;

    public function __construct(private Settings $settings, private UserRepository $users)
    {
    }

    /** @throws ApiProblem si l'adresse est mal écrite, ou déjà celle d'un autre compte quand elles doivent être uniques */
    public function check(string $email, ?User $owner = null): void
    {
        if ('' === $email) {
            return;
        }
        if (false === filter_var($email, \FILTER_VALIDATE_EMAIL) || \strlen($email) > self::MAX_LENGTH) {
            throw new ApiProblem(422, 'admin_import_err_email');
        }
        if ($this->settings->bool('mail_user_unique')) {
            foreach ($this->users->findBy(['email' => $email]) as $other) {
                if ($other !== $owner) {
                    throw new ApiProblem(422, 'mail_user_unique_error');
                }
            }
        }
    }
}
