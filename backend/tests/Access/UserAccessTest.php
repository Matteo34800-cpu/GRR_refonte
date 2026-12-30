<?php

declare(strict_types=1);

namespace App\Tests\Access;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Access\UserAccessLoader;
use App\Resource\Area;
use App\Resource\Room;
use App\Resource\Site;
use App\Tests\Support\DatabaseTestCase;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;

final class UserAccessTest extends DatabaseTestCase
{
    private int $area;
    private int $room;
    private int $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('ALICE');
        $this->area = $this->createArea(['access' => 'r']);
        $this->room = $this->createRoom($this->area, ['who_can_see' => 3, 'who_can_book' => 0]);
        $this->site = $this->insert('site', ['sitename' => 'Campus', 'access' => 'r']);
        $this->insert('j_site_area', ['id_site' => $this->site, 'id_area' => $this->area]);
    }

    #[DataProvider('statuses')]
    public function testLevelGivenByTheStatus(string $status, AccessLevel $level): void
    {
        $this->connection->update('grr_utilisateurs', ['statut' => $status], ['login' => 'ALICE']);

        self::assertSame($level, $this->access()->highestLevel());
        self::assertSame($level, $this->access()->levelOn($this->find(Room::class, $this->room)));
        self::assertSame(\in_array($status, ['gestionnaire_utilisateur', 'administrateur'], true), $this->access()->managesUsers);
    }

    /** @return iterable<array{string, AccessLevel}> */
    public static function statuses(): iterable
    {
        yield ['visiteur', AccessLevel::Visitor];
        yield ['utilisateur', AccessLevel::User];
        yield ['gestionnaire_utilisateur', AccessLevel::User];
        yield ['administrateur', AccessLevel::Administrator];
        yield ['statut inconnu', AccessLevel::Visitor];
    }

    public function testAnonymousAndInactiveUsersHaveNoLevel(): void
    {
        $loader = static::getContainer()->get(UserAccessLoader::class);
        self::assertSame(AccessLevel::Anonymous, $loader->load(null)->highestLevel());

        $this->connection->update('grr_utilisateurs', ['etat' => 'inactif', 'statut' => 'administrateur'], ['login' => 'ALICE']);
        self::assertSame(AccessLevel::Anonymous, $this->access()->highestLevel());
        self::assertFalse($this->access()->managesUsers);
    }

    public function testRoomManager(): void
    {
        self::assertFalse($this->canSeeRoom());
        $this->insert('j_user_room', ['login' => 'ALICE', 'id_room' => $this->room]);

        self::assertTrue($this->canSeeRoom());
        self::assertTrue($this->access()->isOnBookingListOf($this->find(Room::class, $this->room)));
        self::assertSame(AccessLevel::User, $this->access()->levelOn($this->find(Room::class, $this->createRoom($this->area))));
        self::assertFalse($this->access()->canAdministrate());
    }

    public function testAreaAdministrator(): void
    {
        $this->insert('j_useradmin_area', ['login' => 'ALICE', 'id_area' => $this->area]);

        self::assertSame(AccessLevel::AreaAdministrator, $this->access()->levelOn($this->find(Room::class, $this->room)));
        self::assertTrue($this->access()->canAdministrate());
    }

    public function testSiteAdministratorOnlyCountsWithTheMultisiteModule(): void
    {
        $this->insert('j_useradmin_site', ['login' => 'ALICE', 'id_site' => $this->site]);
        self::assertSame(AccessLevel::User, $this->access()->levelOn($this->find(Room::class, $this->room)));

        $this->setting('module_multisite', '1');
        self::assertSame(AccessLevel::SiteAdministrator, $this->access()->levelOn($this->find(Room::class, $this->room)));
        self::assertTrue($this->access()->canSeeArea($this->find(Area::class, $this->area)));
        self::assertTrue($this->access()->canSeeSite($this->find(Site::class, $this->site)));
    }

    public function testRestrictedAreaIsOpenedPersonByPerson(): void
    {
        self::assertFalse($this->access()->canSeeArea($this->find(Area::class, $this->area)));
        $this->insert('j_user_area', ['login' => 'ALICE', 'id_area' => $this->area]);
        self::assertTrue($this->access()->canSeeArea($this->find(Area::class, $this->area)));
    }

    public function testRestrictedSiteIsOpenedToAGroup(): void
    {
        $this->setting('module_multisite', '1');
        self::assertFalse($this->access()->canSeeSite($this->find(Site::class, $this->site)));
        $this->insert('j_group_site', ['idgroupes' => 7, 'id_site' => $this->site]);
        $this->insert('utilisateurs_groupes', ['login' => 'ALICE', 'idgroupes' => 7]);
        self::assertTrue($this->access()->canSeeSite($this->find(Site::class, $this->site)));
    }

    public function testBookingList(): void
    {
        self::assertFalse($this->access()->isOnBookingListOf($this->find(Room::class, $this->room)));
        $this->insert('j_userbook_room', ['login' => 'ALICE', 'id_room' => $this->room]);
        self::assertTrue($this->access()->isOnBookingListOf($this->find(Room::class, $this->room)));
    }

    public function testInterfacePermissions(): void
    {
        $this->setting('allow_search_level', '2');
        $this->setting('mail_etat_destinataire', '1');
        self::assertSame(['administrate' => false, 'search' => false, 'twoFactor' => false, 'myConnections' => false, 'myBookings' => false, 'requestBooking' => true], $this->getJson('/api/me')['permissions']);

        $me = $this->login('ALICE');
        self::assertSame(['administrate' => false, 'search' => true, 'twoFactor' => false, 'myConnections' => false, 'myBookings' => false, 'requestBooking' => false], $me['permissions']);
        self::assertNull($me['connectedUsers']);
    }

    private function access(): UserAccess
    {
        $this->clearEntities();

        return static::getContainer()->get(UserAccessLoader::class)->load($this->find(User::class, 'ALICE'));
    }

    private function canSeeRoom(): bool
    {
        return $this->access()->canSeeRoom($this->find(Room::class, $this->room));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function find(string $class, int|string $id): object
    {
        return static::getContainer()->get(EntityManagerInterface::class)->find($class, $id) ?? throw new \LogicException("$class $id introuvable.");
    }
}
