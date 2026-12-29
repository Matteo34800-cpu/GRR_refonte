<?php

declare(strict_types=1);

namespace App\Account\Api\Administration;

/** Ce que l'on peut faire à plusieurs comptes à la fois. La valeur sert dans l'API. */
enum BulkAction: string
{
    case Activate = 'activate';
    case Deactivate = 'deactivate';
    case Delete = 'delete';
}
