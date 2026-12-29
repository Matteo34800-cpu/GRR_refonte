<?php

declare(strict_types=1);

namespace App\Tests\Import;

use App\Tests\Support\DatabaseTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ImportTest extends DatabaseTestCase
{
    private const URL = '/api/admin/import';
    private const EXAMPLES = __DIR__.'/../../../admin/ressources/';

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->login('CHEF');
        $this->setting('begin_bookings', (string) strtotime('2020-01-01 Europe/Paris'));
        $this->setting('end_bookings', (string) strtotime('2037-12-31 Europe/Paris'));
        foreach (['pass_leng' => '8', 'pass_nb_min' => '0', 'pass_nb_maj' => '0', 'pass_nb_ch' => '0', 'pass_nb_sp' => '0'] as $name => $value) {
            $this->setting($name, $value);
        }
        foreach (['Ressource 1', 'Salle 101', 'Labo 2'] as $name) {
            $this->createRoom($this->createArea(['twentyfourhour_format_area' => 1]), ['room_name' => $name]);
        }
        $this->connection->executeStatement('DELETE FROM grr_type_area');
        $this->insert('type_area', ['type_name' => 'Cours', 'type_letter' => 'C', 'order_display' => 1, 'disponible' => '2', 'couleurhexa' => '#FFFFFF', 'couleurtexte' => '#000000', 'couleuricone' => '#000000']);
    }

    public function testExampleFilesAreRead(): void
    {
        $formats = array_column($this->getJson(self::URL)['formats'], 'columns', 'type');
        self::assertCount(4, $formats);
        self::assertSame(['Groupe1', 'Le groupe 1', '0'], $this->read('import-groupes.csv')[1]);
        self::assertCount(12, $this->read('import-reservations-undeuxtemps.csv')[0]);

        $path = (string) tempnam(sys_get_temp_dir(), 'grr');
        file_put_contents($path, "Caf\xE9,b");
        self::assertSame([['Café', 'b']], $this->upload($path, ','));
        file_put_contents($path, '');
        $this->upload($path, ',');
        self::assertResponseStatusCodeSame(422);
    }

    public function testGroupsAndTypesAreCreatedOrUpdated(): void
    {
        $this->insert('groupes', ['nom' => 'Groupe1', 'description' => 'Avant', 'archive' => 1]);
        $columns = ['gr_nom', 'gr_description', 'gr_archiver'];
        $rows = [['Groupe1', "L'équipe", '0'], ['Groupe2', '', 'oui'], ['', '', '0'], ['Groupe3', '', '1']];

        $checked = $this->post('/check', 'groupes', $columns, $rows)['rows'];
        self::assertSame([true, false, false, false], array_column($checked, 'exists'));
        self::assertSame(['admin_import_err_valeur_attendue'], array_column($checked[1]['errors'], 'error'));
        self::assertSame(['gr_nom'], array_keys($checked[2]['errors']));
        self::assertSame(['ignored' => 2, 'imported' => 2, 'timetable' => null, 'failures' => []], $this->post('', 'groupes', $columns, $rows));
        self::assertSame(['Groupe1' => '0', 'Groupe3' => '1'], array_map(strval(...), $this->connection->fetchAllKeyValue('SELECT nom, archive FROM grr_groupes ORDER BY nom')));

        $result = $this->post('', 'types', ['type_identifiant', 'type_nom'], [['C', 'Cours magistral'], ['AB', 'Atelier'], ['abc', 'Non']]);
        self::assertSame([2, 1], [$result['imported'], $result['ignored']]);
        self::assertSame(['AB' => 'Atelier', 'C' => 'Cours magistral'], $this->connection->fetchAllKeyValue('SELECT type_letter, type_name FROM grr_type_area ORDER BY type_letter'));
    }

    public function testUsersKeepWhatTheFileDoesNotSay(): void
    {
        $this->createUser('ALICE', ['nom' => 'Avant', 'email' => 'alice@example.org', 'etat' => 'inactif']);
        $group = $this->insert('groupes', ['nom' => 'Profs', 'description' => '']);
        $columns = ['user_identifiant', 'user_nom', 'user_prenom', 'user_statut', 'user_mot_de_passe', 'user_authentification', 'user_groupes'];
        $rows = [
            ['alice', "D'Ici", 'Alice', 'usager', '', 'local', 'Profs'],
            ['bob', 'Bob', 'Bob', 'utilisateur', 'un-long-secret', 'local', ''],
            ['carl', 'Carl', 'Carl', 'utilisateur', 'court', 'local', 'Inconnu'],
            ['dora', 'Dora', 'Dora', 'utilisateur', '', 'local', ''],
            ['eric', 'Eric', 'Eric', 'utilisateur', '', 'ext', ''],
        ];

        $checked = $this->post('/check', 'utilisateurs', $columns, $rows)['rows'];
        self::assertSame([[], [], ['user_mot_de_passe', 'user_groupes'], ['user_identifiant'], []], array_map(static fn (array $row): array => array_keys($row['errors']), $checked));
        self::assertSame('visiteur', $checked[0]['values']['user_statut']);
        $result = $this->post('', 'utilisateurs', $columns, $rows);
        self::assertSame([3, 2, []], [$result['imported'], $result['ignored'], $result['failures']]);

        self::assertSame(
            ['nom' => 'D&#039;Ici', 'email' => 'alice@example.org', 'etat' => 'inactif', 'statut' => 'visiteur'],
            $this->connection->fetchAssociative("SELECT nom, email, etat, statut FROM grr_utilisateurs WHERE login = 'ALICE'"),
        );
        self::assertSame([$group], $this->connection->fetchFirstColumn("SELECT idgroupes FROM grr_utilisateurs_groupes WHERE login = 'ALICE'"));
        self::assertSame('ext', $this->connection->fetchOne("SELECT source FROM grr_utilisateurs WHERE login = 'ERIC'"));
    }

    public function testBookingsAreCreatedOnFreePlaces(): void
    {
        $columns = ['resa_date_debut', 'resa_heure_debut', 'resa_date_fin', 'resa_heure_fin', 'resa_ressource', 'resa_description', 'resa_type'];
        $rows = [
            ['18/09/2035', '08h00', '', '9h00', 'ressource 1', 'Un', 'C'],
            ['18/09/2035', '08h30', '18/09/2035', '09h30', 'Ressource 1', 'En conflit avec la ligne du dessus', 'C'],
            ['19/09/2035', '10h00', '18/09/2035', '10h00', 'Ressource 1', 'Finit avant', 'C'],
            ['19/09/2035', '10h00', '20/09/2035', '10h00', 'Ressource 1', 'Deux jours', 'C'],
            ['19/09/2010', '10h00', '', '11h00', 'Inconnue', 'Rien de bon', 'Z'],
        ];

        $checked = $this->post('/check', 'reservations', $columns, $rows)['rows'];
        self::assertSame([[], [], ['admin_import_err_plage'], [], ['admin_import_err_ressource', 'admin_import_err_type_reservation']], array_map(static fn (array $row): array => array_column($row['errors'], 'error'), $checked));
        $result = $this->post('', 'reservations', $columns, $rows);
        self::assertSame([2, 2], [$result['imported'], $result['ignored']]);
        self::assertSame([['line' => 1, 'weekday' => null, 'label' => '', 'error' => 'admin_import_err_occupe', 'params' => []]], $result['failures']);
        self::assertSame(
            [strtotime('2035-09-18 09:00 Europe/Paris'), strtotime('2035-09-20 10:00 Europe/Paris')],
            $this->connection->fetchFirstColumn("SELECT end_time FROM grr_entry WHERE create_by = 'CHEF' ORDER BY id"),
        );
    }

    public function testATimetableBecomesWeeklySeries(): void
    {
        $room = $this->connection->fetchOne("SELECT id FROM grr_room WHERE room_name = 'Salle 101'");
        $replaced = $this->insert('entry', ['room_id' => $room, 'start_time' => strtotime('2035-09-10 08:00 Europe/Paris'), 'end_time' => strtotime('2035-09-10 09:00 Europe/Paris'), 'name' => '', 'create_by' => 'CHEF', 'type' => 'C']);
        $columns = ['udt_jour', 'udt_horaire', 'udt_classe', 'udt_discipline', 'udt_enseignant', 'udt_salle'];
        // Le 3 septembre 2035 est un lundi
        $period = ['firstDay' => '2035-09-04', 'lastDay' => '2035-09-24'];

        $result = $this->post('', 'reservations', $columns, $this->read('import-reservations-undeuxtemps.csv'), ['format' => 'undeuxtemps'] + $period);
        // Lundi : deux heures qui se suivent, le mardi : deux classes ensemble, le repas est ignoré
        self::assertSame(['ignored' => 1, 'imported' => 4, 'timetable' => ['series' => 2, 'bookings' => 6, 'deleted' => 1], 'failures' => []], $result);
        self::assertSame('1S2 et 1S3 - PHYSIQUE', $this->connection->fetchOne("SELECT name FROM grr_repeat WHERE description = 'MARTIN C.'"));
        self::assertSame([strtotime('2035-09-10 08:00 Europe/Paris'), strtotime('2035-09-10 10:30 Europe/Paris')], $this->connection->fetchNumeric('SELECT start_time, end_time FROM grr_entry WHERE repeat_id > 0 ORDER BY start_time LIMIT 1 OFFSET 1'));
        self::assertSame(1, $this->connection->fetchOne('SELECT supprimer FROM grr_entry WHERE id = ?', [$replaced]));

        $this->post('', 'reservations', $columns, [], ['format' => 'undeuxtemps', 'firstDay' => '2035-09-04', 'lastDay' => '2039-09-24'], 422);
        self::assertSame('admin_import_periode_plage', $this->responseJson()['error']);
    }

    public function testMistakesAreRefused(): void
    {
        $this->post('', 'groupes', ['gr_description'], [], [], 422);
        $this->post('', 'secrets', ['gr_nom'], [], [], 422);
        $this->post('', 'groupes', ['gr_nom', 'gr_nom'], [], [], 422);
        $this->createUser('BOB');
        $this->login('BOB');
        $this->getJson(self::URL, 403);
    }

    /**
     * @param list<string>         $columns
     * @param list<list<string>>   $rows
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function post(string $path, string $type, array $columns, array $rows, array $options = [], int $status = 200): array
    {
        $this->client->jsonRequest('POST', self::URL.$path, $options + ['type' => $type, 'format' => 'grr_standard', 'multipleSeparator' => ',', 'columns' => $columns, 'rows' => $rows]);
        self::assertResponseStatusCodeSame($status);

        return $this->responseJson();
    }

    /** @return list<list<string>> */
    private function read(string $example): array
    {
        $copy = (string) tempnam(sys_get_temp_dir(), 'grr');
        copy(self::EXAMPLES.$example, $copy);

        return $this->upload($copy, ';');
    }

    /** @return list<list<string>> */
    private function upload(string $path, string $separator): array
    {
        $this->client->request('POST', self::URL.'/file', ['separator' => $separator], ['file' => new UploadedFile($path, 'essai.csv', test: true)]);

        return $this->responseJson()['rows'] ?? [];
    }
}
