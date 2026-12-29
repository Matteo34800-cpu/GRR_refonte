<?php

declare(strict_types=1);

namespace App\Module;

/** Endroits où un module peut ajouter du contenu. La valeur sert dans l'API. */
enum Place: string
{
    /** Au-dessus du formulaire de connexion. */
    case LoginPage = 'login-page';
    /** Dans le bandeau, à la place du lien de connexion. */
    case LoginLink = 'login-link';
    /** Dans le bandeau d'une personne connectée. */
    case Header = 'header';
    /** Au-dessus des plannings. */
    case Planning = 'planning';
    /** Dans le formulaire d'une ressource, une fois créée. */
    case RoomForm = 'room-form';
}
