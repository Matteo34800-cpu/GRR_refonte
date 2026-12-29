<?php

declare(strict_types=1);

namespace App\ExternalLogin\SingleSignOn;

/** Le serveur CAS n'a pas reconnu la personne. Le message est technique. */
final class CasFailure extends \RuntimeException
{
}
