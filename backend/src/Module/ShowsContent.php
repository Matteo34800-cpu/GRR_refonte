<?php

declare(strict_types=1);

namespace App\Module;

use App\User\User;

interface ShowsContent extends Module
{
    /**
     * @param ?User $user   personne connectée
     * @param ?int  $roomId ressource du formulaire, pour Place::RoomForm
     *
     * @return string HTML sûr, affiché tel quel : au module d'échapper ses données. Vide s'il n'a rien à montrer ici.
     */
    public function contentAt(Place $place, ?User $user, ?int $roomId): string;
}
