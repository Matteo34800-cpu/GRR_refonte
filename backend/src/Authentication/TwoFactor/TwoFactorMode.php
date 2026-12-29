<?php

declare(strict_types=1);

namespace App\Authentication\TwoFactor;

/** Réglage « double_auth ». */
enum TwoFactorMode: int
{
    case Off = 0;
    /** Au choix de chacun. */
    case Optional = 1;
    case Administrators = 2;
    case Everyone = 3;
}
