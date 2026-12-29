<?php

declare(strict_types=1);

namespace App\PublicApi\View;

use App\Localization\Locales;
use App\User\User;

final readonly class PersonView
{
    public function __construct(private Locales $locales)
    {
    }

    /** @return array<string, string> */
    public function describe(User $user): array
    {
        return [
            'login' => $user->getUserIdentifier(),
            'first_name' => $user->firstName(),
            'last_name' => $user->lastName(),
            'email' => $user->email(),
            'status' => $user->status()->value,
            'language' => $user->locale() ?: $this->locales->default(),
        ];
    }
}
