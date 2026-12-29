<?php

declare(strict_types=1);

namespace App\Tests\Resource;

use App\Tests\Support\DatabaseTestCase;
use Symfony\Component\Filesystem\Filesystem;

final class RoomTest extends DatabaseTestCase
{
    private const PICTURES = __DIR__.'/../../var/test/ressources';

    private int $area;
    private int $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setting('visu_fiche_description', '1');
        $this->setting('acces_fiche_reservation', '3');
        $this->setting('tokenprivee', 'clé');
        $this->area = $this->createArea(['area_name' => 'Bâtiment A', 'access' => 'r', 'max_booking' => 4]);
        $this->room = $this->createRoom($this->area, [
            'room_name' => 'Salle Vénus', 'description' => 'L&#039;étage', 'comment_room' => '<p onclick="x()">Clé à l’accueil</p>', 'capacity' => 12, 'picture_room' => 'ancienne.png',
        ]);
        $this->createUser('ALICE');
        $this->createUser('BOB', ['nom' => 'Martin', 'prenom' => 'Bob', 'etat' => 'inactif']);
        $this->insert('j_user_area', ['login' => 'ALICE', 'id_area' => $this->area]);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove(self::PICTURES);
        parent::tearDown();
    }

    public function testSheetShowsWhatTheLevelAllows(): void
    {
        $this->login('ALICE');

        $sheet = $this->getJson("/api/rooms/$this->room/sheet");
        self::assertSame(['Salle Vénus', "L'étage", '', 12], [$sheet['name'], $sheet['description'], $sheet['commentHtml'], $sheet['capacity']]);
        self::assertSame([null, 4, null], [$sheet['maxBookings'], $sheet['maxAreaBookings'], $sheet['maxDaysAhead']]);
        self::assertSame([], $sheet['pictures']);

        $this->insert('j_user_room', ['login' => 'ALICE', 'id_room' => $this->room]);
        self::assertSame('<p>Clé à l’accueil</p>', $this->getJson("/api/rooms/$this->room/sheet")['commentHtml']);
    }

    public function testSheetIsClosedWithItsArea(): void
    {
        $this->connection->executeStatement('DELETE FROM grr_j_user_area');
        $this->login('ALICE');

        $this->getJson("/api/rooms/$this->room/sheet", 403);
        $this->getJson('/api/rooms/9999/sheet', 404);
    }

    public function testPicturesStartWithTheMainOne(): void
    {
        $directory = \sprintf('%s/%d-%s', self::PICTURES, $this->room, hash('ripemd128', $this->room.'clé'));
        foreach (['ancienne.png', 'img_1_b.jpg', 'img_1_a.jpg', 'index.php'] as $name) {
            (new Filesystem())->dumpFile("$directory/$name", 'image');
        }
        $this->login('ALICE');

        $pictures = $this->getJson("/api/rooms/$this->room/sheet")['pictures'];
        self::assertSame(['ancienne.png', 'img_1_a.jpg', 'img_1_b.jpg'], array_map(basename(...), $pictures));
        $this->client->request('GET', $pictures[0]);
        self::assertResponseIsSuccessful();
        $this->getJson("/api/rooms/$this->room/pictures/index.php", 404);
    }

    public function testAreaAdministratorsSeeWhoHasRights(): void
    {
        $this->insert('j_user_room', ['login' => 'BOB', 'id_room' => $this->room]);
        $this->insert('j_mailuser_room', ['login' => 'BOB', 'id_room' => $this->room]);
        $this->login('ALICE');
        $this->getJson("/api/rooms/$this->room/access", 403);
        $this->getJson("/api/areas/$this->area/access", 403);

        $this->insert('j_useradmin_area', ['login' => 'ALICE', 'id_area' => $this->area]);
        $alice = ['login' => 'ALICE', 'name' => "O'Neil Alice", 'isActive' => true];
        $bob = ['login' => 'BOB', 'name' => 'Martin Bob', 'isActive' => false];

        $room = $this->getJson("/api/rooms/$this->room/access");
        self::assertSame([[$alice], [$bob], [$bob], [$alice], null], [$room['areaAdministrators'], $room['managers'], $room['followers'], $room['areaMembers'], $room['bookers']]);
        $area = $this->getJson("/api/areas/$this->area/access");
        self::assertSame(['Bâtiment A', true, [$alice], [$alice]], array_values($area));
    }
}
