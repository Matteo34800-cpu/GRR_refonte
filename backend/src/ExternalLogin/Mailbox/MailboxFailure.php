<?php

declare(strict_types=1);

namespace App\ExternalLogin\Mailbox;

/** Le serveur de courrier ne répond pas comme prévu. Le message est technique. */
final class MailboxFailure extends \RuntimeException
{
}
