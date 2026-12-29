<?php

declare(strict_types=1);

namespace App\Authentication;

use Symfony\Component\Validator\Constraint;

/** Mot de passe conforme aux exigences réglées dans l'administration. */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class AcceptablePassword extends Constraint
{
}
