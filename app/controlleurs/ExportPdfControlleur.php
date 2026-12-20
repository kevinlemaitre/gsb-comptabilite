
<?php

require_once __DIR__ . '/../services/PdfService.php';
require_once __DIR__ . '/../modeles/FactureClient.php';

class ExportPdfControlleur
{
    private PDO $pdo;
    private FactureClient $facture;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->facture = new FactureClient($pdo);
    }

    public function factureClient(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            http_response_code(400);
            exit('Identifiant de facture invalide.');
        }

        $facture = $this->facture->obtenirParId($id);

        if (!$facture) {
            http_response_code(404);
            exit('Facture introuvable.');
        }

        ob_start();
        require __DIR__ . '/../vues/pdf/facture_client.php';
        $html = ob_get_clean();

        PdfService::generer(
            $html,
            'facture-client-' . $id . '.pdf'
        );
    }
}
