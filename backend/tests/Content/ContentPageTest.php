<?php

declare(strict_types=1);

namespace App\Tests\Content;

use App\Tests\Support\DatabaseTestCase;

final class ContentPageTest extends DatabaseTestCase
{
    public function testShowsPagesButNotInternalTexts(): void
    {
        $this->insertPage('horaires', ['titre' => 'Horaires d&#039;été', 'valeur' => '<b>8 h</b><script>x</script>']);
        $this->insertPage('mails_test', ['systeme' => 1]);

        self::assertSame(['title' => "Horaires d'été", 'html' => '<b>8 h</b>'], $this->getJson('/api/pages/horaires'));
        $this->getJson('/api/pages/mails_test', 404);
        $this->getJson('/api/pages/popup', 403);
    }

    public function testOffersLinksByStatusAndPlace(): void
    {
        $this->insertPage('a', ['titre' => 'Aide', 'emplacement' => 1, 'ordre' => 2, 'lien' => 'https://aide.test']);
        $this->insertPage('b', ['titre' => 'Équipe', 'emplacement' => 1, 'ordre' => 1, 'statutmini' => 'utilisateur', 'nouveauonglet' => 0]);
        $this->insertPage('c', ['titre' => 'Accueil', 'emplacement' => 2]);

        self::assertSame(['Aide'], array_column($this->getJson('/api/me')['headerLinks'], 'label'));
        self::assertSame(['Accueil'], array_column($this->getJson('/api/config')['loginLinks'], 'label'));
        $this->createUser('ALICE');
        $this->login('ALICE');
        self::assertSame([
            ['label' => 'Équipe', 'url' => '', 'opensNewTab' => false],
            ['label' => 'Aide', 'url' => 'https://aide.test', 'opensNewTab' => true],
        ], $this->getJson('/api/me')['headerLinks']);
    }

    public function testShowsTheAnnouncementUntilItIsDismissed(): void
    {
        $this->connection->executeStatement("UPDATE grr_page SET valeur = 'Fermé lundi' WHERE nom = 'popup'");
        $this->createUser('ALICE', ['popup' => 1]);
        $this->login('ALICE');

        self::assertTrue($this->getJson('/api/me')['hasAnnouncement']);
        self::assertSame('Fermé lundi', $this->getJson('/api/pages/popup')['html']);
        $this->client->request('POST', '/api/pages/popup/dismissal');
        self::assertFalse($this->getJson('/api/me')['hasAnnouncement']);
    }

    /** @param array<string, scalar> $values */
    private function insertPage(string $name, array $values): void
    {
        $this->insert('page', ['nom' => $name, 'titre' => '', 'valeur' => '', 'systeme' => 0, 'statutmini' => 'nc', 'lien' => '', 'nouveauonglet' => 1, 'ordre' => 0, 'emplacement' => 0, ...$values]);
    }
}
