<?php

declare(strict_types=1);

namespace App\Maintenance;

use App\Administration\GrrWebsite;
use App\Settings\Settings;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Copie de toute la base dans un fichier SQL, au format de l'ancienne version : chacune restaure les fichiers de l'autre. */
final readonly class Backup
{
    /** Tables dont seule la structure est gardée. */
    private const WITHOUT_DATA = ['log', 'log_mail'];

    public function __construct(private Connection $connection, private Tables $tables, private DatabaseTables $databaseTables, private Settings $settings, private ClockInterface $clock)
    {
    }

    public function fileName(): string
    {
        return \sprintf('%s_le_%s.sql', $this->connection->getDatabase(), $this->now()->format('Y_m_d_\\a_H\hi'));
    }

    public function download(): StreamedResponse
    {
        return new StreamedResponse($this->sql(), headers: [
            'Content-Type' => 'application/sql',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $this->fileName()),
            'Cache-Control' => 'no-store',
        ]);
    }

    /** @return iterable<string> morceaux du fichier, à écrire au fur et à mesure */
    public function sql(): iterable
    {
        yield \sprintf("#**************** BASE DE DONNEES %s ****************\n", $this->connection->getDatabase());
        yield $this->now()->format('\# \L\e : d m Y \a H\h i')."\n";
        yield '# Version PHP : '.\PHP_VERSION."\n";
        yield '# Version mySQL : '.$this->databaseTables->serverVersion()."\n";
        yield '# Version GRR : '.GrrWebsite::INSTALLED_VERSION."\n";
        yield "# Fichier SQL compatible PHPMyadmin\n#\n# ******* debut du fichier ********\n";
        $withoutData = array_map($this->tables->name(...), self::WITHOUT_DATA);
        foreach ($this->databaseTables->names() as $table) {
            yield "#\n# Structure de la table $table\n#\nDROP TABLE IF EXISTS `$table`;\n";
            yield $this->connection->fetchAllKeyValue("SHOW CREATE TABLE `$table`")[$table].";\n";
            if (!\in_array($table, $withoutData, true)) {
                yield "#\n# Données de $table\n#\n";
                foreach ($this->connection->iterateNumeric("SELECT * FROM `$table`") as $row) {
                    yield \sprintf("INSERT INTO `%s` values (%s);\n", $table, implode(', ', array_map($this->value(...), $row)));
                }
            }
        }
        yield '#********* fin du fichier ***********';
        $this->settings->write('backup_date', (string) $this->clock->now()->getTimestamp());
    }

    /** Sur une seule ligne : la restauration lit une requête jusqu'à la fin de la ligne qui porte son point-virgule. */
    private function value(mixed $value): string
    {
        return \is_scalar($value) ? strtr($this->connection->quote((string) $value), ["\n" => '\n', "\r" => '\r']) : 'NULL';
    }

    private function now(): \DateTimeImmutable
    {
        return $this->clock->now()->setTimezone($this->settings->timezone());
    }
}
