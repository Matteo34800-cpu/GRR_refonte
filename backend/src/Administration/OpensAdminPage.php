<?php

declare(strict_types=1);

namespace App\Administration;

/** Élément réglé dans une page de l'administration : qui ouvre cette page peut le changer. */
interface OpensAdminPage
{
    public function page(): AdminPage;
}
