<?php

declare(strict_types=1);

namespace App\Resource;

use App\Booking\BookingPurge;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/** Supprime un site, un domaine ou une ressource, avec les droits et les choix par défaut qui y renvoient. */
final readonly class ResourceDeletion
{
    public function __construct(
        private RoomRepository $rooms,
        private RoomPictures $pictures,
        private BookingPurge $bookingPurge,
        private Settings $settings,
        private EntityManagerInterface $entityManager,
        private Connection $connection,
        private Tables $tables,
    ) {
    }

    /** Les domaines du site restent, sans site. */
    public function deleteSite(Site $site): void
    {
        $this->deleteLinks('id_site', $site->id(), ['j_site_area', 'j_group_site', 'j_groupadmin_site', 'j_useradmin_site', 'j_user_site']);
        $this->forgetDefault('site', $site->id());
        $this->remove($site);
    }

    /** @throws ApiProblem si le domaine contient encore des ressources */
    public function deleteArea(Area $area): void
    {
        if ($this->rooms->count(['area' => $area]) > 0) {
            throw new ApiProblem(409, 'delarea');
        }
        $this->deleteLinks('id_area', $area->id(), [
            'overload', 'area_periodes', 'j_groupadmin_area', 'j_useradmin_area', 'j_type_area', 'j_user_area', 'j_group_area',
        ]);
        $this->forgetDefault('area', $area->id());
        $this->remove($area);
    }

    public function deleteRoom(Room $room): void
    {
        $this->bookingPurge->ofRooms([$room->id()]);
        $this->deleteLinks('id_room', $room->id(), ['j_mailuser_room', 'j_groupadmin_room', 'j_group_room', 'j_user_room', 'j_userbook_room']);
        $this->forgetDefault('room', $room->id());
        $this->pictures->removeAll($room);
        $this->remove($room);
    }

    /** @param list<string> $tables */
    private function deleteLinks(string $column, int $id, array $tables): void
    {
        foreach ($tables as $table) {
            $this->connection->delete($this->tables->name($table), [$column => $id]);
        }
    }

    /** Ce qui était proposé d'office à l'ouverture de GRR, pour tous et pour chaque compte. */
    private function forgetDefault(string $kind, int $id): void
    {
        $this->connection->update($this->tables->name('utilisateurs'), ["default_$kind" => -1], ["default_$kind" => $id]);
        if ($this->settings->int("default_$kind") === $id) {
            $this->settings->remove("default_$kind");
        }
    }

    private function remove(object $entity): void
    {
        $this->entityManager->remove($entity);
        $this->entityManager->flush();
    }
}
