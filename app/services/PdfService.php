
<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfService
{
    
public static function generer(
    string $html,
    string $nomFichier,
    string $format = 'A4',
    string $orientation = 'portrait'
): void {
    $options = new Options();

    $options->set('isRemoteEnabled', false);
    $options->set('isHtml5ParserEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);

    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper($format, $orientation);
    $dompdf->render();

    // Supprime les éventuels caractères parasites avant l'envoi du PDF.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $dompdf->stream($nomFichier, [
        'Attachment' => true
    ]);

    exit;
}

}
