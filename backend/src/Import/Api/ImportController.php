<?php

declare(strict_types=1);

namespace App\Import\Api;

use App\Access\UserAccess;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Import\CsvFile;
use App\Import\ImportContext;
use App\Import\Importer;
use App\Import\ImportField;
use App\Import\Imports;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Importe un fichier en trois appels : le lire, le contrôler, l'enregistrer. Entre deux, la page garde les lignes. */
#[Route('/api/admin/import')]
final readonly class ImportController
{
    public function __construct(private AdminGuard $guard, private Imports $imports, private Settings $settings)
    {
    }

    /** Ce que l'on peut importer, et les dates où l'on peut réserver. */
    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Import, $user);
        $formats = [];
        foreach ($this->imports->importers() as $importer) {
            foreach ($importer->formats() as $format => $columns) {
                $formats[] = [
                    'type' => $importer->type(),
                    'format' => $format,
                    'fields' => array_map(static fn (ImportField $field): array => get_object_vars($field), $importer->fields()),
                    'columns' => $columns,
                    'needsPeriod' => $importer->needsPeriod(),
                ];
            }
        }

        return new JsonResponse(['formats' => $formats, 'lastDay' => $this->day($this->settings->int('end_bookings'))->format('Y-m-d')]);
    }

    /** Champs « file » et « separator ». */
    #[Route('/file', methods: ['POST'])]
    public function read(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Import, $user);
        $file = $request->files->get('file');
        if (!$file instanceof UploadedFile) {
            throw new ApiProblem(422, 'admin_import_users_csv11');
        }
        if (!$file->isValid()) {
            throw new ApiProblem(422, 'admin_import_fichier_illisible');
        }
        $rows = CsvFile::rows($file->getPathname(), substr($request->request->getString('separator'), 0, 1) ?: ';');

        return new JsonResponse(['columnCount' => max(array_map(\count(...), $rows)), 'rows' => $rows]);
    }

    /** @see self::rows() pour les données attendues */
    #[Route('/check', methods: ['POST'])]
    public function check(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        [$importer, $context, $rows] = $this->rows($request, $user);
        $result = array_map(function (array $row) use ($importer, $context): array {
            $problems = $this->imports->problems($importer, $row, $context);

            return [
                'values' => $row,
                'exists' => $importer->exists($row),
                'errors' => (object) array_map(static fn (ApiProblem $problem): array => ['error' => $problem->getMessage(), 'params' => $problem->params], $problems),
            ];
        }, $rows);

        return new JsonResponse(['rows' => $result]);
    }

    /** N'enregistre que les lignes correctes. */
    #[Route(methods: ['POST'])]
    public function import(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        [$importer, $context, $rows] = $this->rows($request, $user);
        set_time_limit(0);
        $valid = array_filter($rows, fn (array $row): bool => [] === $this->imports->problems($importer, $row, $context));

        return new JsonResponse(['ignored' => \count($rows) - \count($valid), ...$importer->import($valid, $context)->jsonSerialize()]);
    }

    /**
     * « columns » : champ de chaque colonne, vide pour l'ignorer ; « rows » : lignes telles que lues dans le fichier.
     *
     * @return array{Importer, ImportContext, list<array<string, string>>}
     */
    private function rows(Request $request, ?User $user): array
    {
        $access = $this->guard->open(AdminPage::Import, $user);
        $payload = Payload::of($request);
        $importer = $this->imports->importer($payload->string('type'), $payload->string('format'));
        $columns = array_filter($payload->stringsById('columns'), static fn (string $field): bool => '' !== $field);
        $this->checkColumns($importer, $columns);
        $context = $this->context($importer, $payload, $user ?? throw new \LogicException('Page ouverte sans compte.'), $access);
        $rows = $payload->raw('rows');
        if (!\is_array($rows)) {
            throw new ApiProblem(400, 'invalid_parameters');
        }

        return [$importer, $context, array_map(function (mixed $cells) use ($importer, $columns): array {
            if (!\is_array($cells) || $cells !== array_filter($cells, is_string(...))) {
                throw new ApiProblem(400, 'invalid_parameters');
            }

            return $this->imports->read($importer, $columns, array_values($cells));
        }, array_values($rows))];
    }

    /** @param array<int, string> $columns */
    private function checkColumns(Importer $importer, array $columns): void
    {
        $known = array_map(static fn (ImportField $field): string => $field->name, $importer->fields());
        $required = array_map(static fn (ImportField $field): string => $field->name, array_filter($importer->fields(), static fn (ImportField $field): bool => $field->isRequired));
        if ([] === $columns) {
            throw new ApiProblem(422, 'admin_import_aucune_colonne');
        }
        if ($columns !== array_unique($columns) || [] !== array_diff($columns, $known) || [] !== array_diff($required, $columns)) {
            throw new ApiProblem(422, 'admin_import_err_obligatoire');
        }
    }

    private function context(Importer $importer, Payload $payload, User $user, UserAccess $access): ImportContext
    {
        $separator = substr($payload->string('multipleSeparator'), 0, 1) ?: ',';
        if (!$importer->needsPeriod()) {
            return new ImportContext($user, $access, $separator);
        }
        $timezone = $this->settings->timezone();
        [$first, $last] = [$payload->date('firstDay', $timezone), $payload->date('lastDay', $timezone)];
        [$opening, $end] = [$this->day($this->settings->int('begin_bookings')), $this->day($this->settings->int('end_bookings'))];
        if (null === $first || null === $last) {
            throw new ApiProblem(422, 'admin_import_periode_invalide');
        }
        if ($last < $first) {
            throw new ApiProblem(422, 'admin_import_periode_ordre');
        }
        if ($first < $opening || $last > $end) {
            throw new ApiProblem(422, 'admin_import_periode_plage', ['%debut%' => $opening->format('d/m/Y'), '%fin%' => $end->format('d/m/Y')]);
        }

        return new ImportContext($user, $access, $separator, $first, $last);
    }

    private function day(int $time): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@'.$time))->setTimezone($this->settings->timezone())->setTime(0, 0);
    }
}
