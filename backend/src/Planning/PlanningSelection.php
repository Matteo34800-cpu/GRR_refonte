<?php

declare(strict_types=1);

namespace App\Planning;

use App\Access\UserAccess;
use App\Resource\Area;
use App\Resource\Room;
use App\Resource\Site;
use App\User\User;

/** Ce que montre un planning, et pour qui : un domaine entier, ou une seule de ses ressources. */
final readonly class PlanningSelection
{
    /** @param list<Room> $rooms ressources à montrer, déjà limitées à celles que cette personne peut voir */
    public function __construct(
        public ?User $user,
        public UserAccess $access,
        public Area $area,
        public ?Room $room,
        public array $rooms,
    ) {
    }

    public function site(): ?Site
    {
        return $this->area->site();
    }
}
