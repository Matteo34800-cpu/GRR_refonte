<?php

declare(strict_types=1);

namespace App\Import;

use App\Shared\Api\ApiProblem;

/** Lit un tableau CSV, en UTF-8 ou dans l'encodage qu'Excel donne sous Windows. */
final readonly class CsvFile
{
    private const BYTE_ORDER_MARK = "\xEF\xBB\xBF";

    /**
     * @return non-empty-list<list<string>> sans les lignes vides
     *
     * @throws ApiProblem
     */
    public static function rows(string $path, string $separator): array
    {
        $content = (string) file_get_contents($path);
        if (str_starts_with($content, self::BYTE_ORDER_MARK)) {
            $content = substr($content, \strlen(self::BYTE_ORDER_MARK));
        } elseif (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $stream = fopen('php://temp', 'r+') ?: throw new \RuntimeException('Mémoire temporaire indisponible.');
        fwrite($stream, (string) $content);
        rewind($stream);
        $rows = [];
        while (false !== $row = fgetcsv($stream, null, $separator, escape: '')) {
            if ([null] !== $row) {
                $rows[] = array_map(static fn (?string $cell): string => trim((string) $cell), $row);
            }
        }
        fclose($stream);

        return $rows ?: throw new ApiProblem(422, 'admin_import_fichier_illisible');
    }
}
