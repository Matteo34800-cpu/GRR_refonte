<?php

declare(strict_types=1);

namespace App\Demo;

use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:demo:install', 'Crée une base de développement avec des données de démonstration, si elle est vide')]
final class InstallDemoCommand extends Command
{
    private const DEMO_PASSWORD = 'Demo-1234';
    private const SETTINGS_FILE = __DIR__.'/../../../include/misc.inc.php';

    public function __construct(
        private readonly Connection $connection,
        private readonly Tables $tables,
        private readonly string $tablePrefix,
    ) {
        parent::__construct();
    }

    public function __invoke(SymfonyStyle $io): int
    {
        // Le script d'installation supprime les tables existantes : ne jamais le lancer sur une base déjà remplie
        if ([] !== $this->connection->createSchemaManager()->introspectTableNames()) {
            $io->note('La base contient déjà des tables : rien à faire.');

            return Command::SUCCESS;
        }

        InstallationScript::run($this->connection, $this->tablePrefix, [
            'VariableInstal01' => 'GRR démo',
            'VariableInstal02' => 'http://localhost:8100/',
            'VariableInstal03' => 'webmestre@example.test',
            'VariableInstal04' => 'support@example.test',
            'VariableInstal05' => password_hash(self::DEMO_PASSWORD, \PASSWORD_DEFAULT),
            'VariableInstal06' => 'admin@example.test',
            'VariableInstal07' => '5.0.0a',
            'VariableInstal08' => 'fr-fr',
        ]);
        $this->insertDefaultSettings();
        $this->insertDemoData();
        $io->success(\sprintf('Base créée. Comptes : ADMINISTRATEUR, ALICE et VISITEUR, mot de passe « %s ».', self::DEMO_PASSWORD));

        return Command::SUCCESS;
    }

    private function insertDefaultSettings(): void
    {
        /** @var array<string, scalar> $defaults */
        $defaults = (static function (): array {
            include self::SETTINGS_FILE;

            return $gm_liste_settings ?? [];
        })();
        $settings = [...$defaults, 'fuseau_horaire' => 'Europe/Paris', 'langues_dispo' => 'fr-fr;en-gb;es-es', 'legend' => '0', 'legend_icones' => '0'];
        // L'ancienne version bloque l'envoi de mails : aucun message ne doit partir d'une base de démonstration
        $settings['grr_mail_method'] = 'bloque';
        foreach ($settings as $name => $value) {
            $this->connection->executeStatement(
                \sprintf('INSERT IGNORE INTO %s (NAME, VALUE) VALUES (?, ?)', $this->tables->name('setting')),
                [$name, (string) $value],
            );
        }
    }

    private function insertDemoData(): void
    {
        foreach (['ALICE' => ['Alice', 'Martin', 'utilisateur'], 'VISITEUR' => ['Victor', 'Durand', 'visiteur']] as $login => [$firstName, $lastName, $status]) {
            $this->connection->insert($this->tables->name('utilisateurs'), [
                'login' => $login, 'prenom' => $firstName, 'nom' => $lastName, 'statut' => $status, 'etat' => 'actif',
                'password' => password_hash(self::DEMO_PASSWORD, \PASSWORD_DEFAULT), 'default_style' => 'default',
                'default_list_type' => 'item', 'default_language' => 'fr-fr', 'source' => 'local',
            ]);
        }

        $rooms = $this->tables->name('room');
        $this->connection->update($rooms, ['room_name' => 'Salle Mercure', 'description' => 'Rez-de-chaussée', 'capacity' => 12], ['id' => 1]);
        $template = $this->connection->fetchAssociative(\sprintf('SELECT * FROM %s WHERE id = 1', $rooms)) ?: [];
        unset($template['id']);
        $this->connection->insert($rooms, [...$template, 'room_name' => 'Salle Vénus', 'description' => '1er étage', 'capacity' => 30, 'order_display' => 1, 'moderate' => 1]);
        $this->connection->insert($rooms, [...$template, 'room_name' => 'Vidéoprojecteur', 'description' => '', 'capacity' => 0, 'order_display' => 2, 'statut_room' => '0']);

        $today = new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris'));
        foreach ([[1, '09:00', '10:30', 'A', 'Cours d&#039;anglais', 'ALICE'], [1, '14:00', '15:00', 'B', 'Conseil', 'ADMINISTRATEUR'], [2, '10:00', '12:00', 'C', 'Atelier', 'ALICE']] as [$room, $start, $end, $type, $name, $login]) {
            $this->connection->insert($this->tables->name('entry'), [
                'room_id' => $room, 'start_time' => $today->modify($start)->getTimestamp(), 'end_time' => $today->modify($end)->getTimestamp(),
                'type' => $type, 'name' => $name, 'description' => '', 'overload_desc' => '', 'create_by' => $login, 'beneficiaire' => $login,
            ]);
        }
    }
}
