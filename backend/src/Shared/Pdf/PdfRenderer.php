<?php

declare(strict_types=1);

namespace App\Shared\Pdf;

use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Convertit une page HTML en PDF.
 *
 * Le HTML doit se suffire à lui-même : styles dans la page, images intégrées avec image().
 * Dompdf n'a accès ni aux fichiers du serveur ni au réseau, même si une saisie arrivait jusqu'au HTML.
 */
final readonly class PdfRenderer
{
    public function __construct(#[Autowire('%kernel.cache_dir%/dompdf')] private string $fontCache)
    {
    }

    public function render(string $html, string $title): string
    {
        // Le dossier de Dompdf, dans vendor/, peut être en lecture seule
        (new Filesystem())->mkdir($this->fontCache);
        $options = new Options();
        $options->setAllowedProtocols(['data://']);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setChroot($this->fontCache);
        $options->setFontCache($this->fontCache);
        $options->setDefaultFont('DejaVu Sans');
        $options->setDefaultPaperSize('a4');

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();
        $pdf->addInfo('Title', $title);
        $pdf->addInfo('Creator', 'GRR');

        return (string) $pdf->output();
    }

    /** Valeur de l'attribut « src » d'une image. */
    public static function image(string $file): string
    {
        return \sprintf('data:%s;base64,%s', mime_content_type($file), base64_encode((string) file_get_contents($file)));
    }
}
