<?php

require_once __DIR__ . '/../services/PdfService.php';
require_once __DIR__ . '/../modeles/FactureClient.php';
require_once __DIR__ . '/../modeles/FactureFournisseur.php';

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


public function factureFournisseur(): void
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$id) {
        http_response_code(400);
        exit('Identifiant de facture invalide.');
    }

    $modele = new FactureFournisseur($this->pdo);
    $facture = $modele->obtenirParId($id);

    if (!$facture) {
        http_response_code(404);
        exit('Facture fournisseur introuvable.');
    }

    ob_start();
    require __DIR__ . '/../vues/pdf/facture_fournisseur.php';
    $html = ob_get_clean();

    PdfService::generer(
        $html,
        'facture-fournisseur-' . $id . '.pdf'
    );
}

public function journalComptable(): void
{
    require_once __DIR__ . '/../modeles/EcritureComptable.php';

    $ecriture = new EcritureComptable($this->pdo);

    $mouvements = $ecriture->obtenirJournalComptable();

    ob_start();
    require __DIR__ . '/../vues/pdf/journal_comptable.php';
    $html = ob_get_clean();

    PdfService::generer(
        $html,
        'journal-comptable.pdf',
        'A4',
        'landscape'
    );
}


public function grandLivre(): void
{
    require_once __DIR__ . '/../modeles/EcritureComptable.php';
    require_once __DIR__ . '/../modeles/CompteComptable.php';

    $id = filter_input(INPUT_GET, 'id_compte', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        http_response_code(400);
        exit('Identifiant de compte invalide.');
    }

    $compteModel = new CompteComptable($this->pdo);
    $compte = $compteModel->obtenirParId($id);

    if (!$compte) {
        http_response_code(404);
        exit('Compte comptable introuvable.');
    }

    $ecriture = new EcritureComptable($this->pdo);
    $mouvements = $ecriture->obtenirGrandLivreParCompte($id);

    ob_start();
    require __DIR__ . '/../vues/pdf/grand_livre.php';
    $html = ob_get_clean();

    PdfService::generer(
        $html,
        'grand-livre-' . $compte['numero_compte'] . '.pdf',
        'A4',
        'landscape'
    );
}


public function balanceGenerale(): void
{
    require_once __DIR__ . '/../modeles/EcritureComptable.php';

    $ecriture = new EcritureComptable($this->pdo);

    $balance = $ecriture->obtenirBalanceGenerale();

    $totalDebit = 0;
    $totalCredit = 0;
    $totalSoldeDebiteur = 0;
    $totalSoldeCrediteur = 0;

    foreach ($balance as &$ligne) {
        $debit = (float) $ligne['total_debit'];
        $credit = (float) $ligne['total_credit'];

        $ligne['solde_debiteur'] = max(0, $debit - $credit);
        $ligne['solde_crediteur'] = max(0, $credit - $debit);

        $totalDebit += $debit;
        $totalCredit += $credit;

        $totalSoldeDebiteur += $ligne['solde_debiteur'];
        $totalSoldeCrediteur += $ligne['solde_crediteur'];
    }

    unset($ligne);

    $equilibree = round($totalDebit, 2) === round($totalCredit, 2);

    ob_start();
    require __DIR__ . '/../vues/pdf/balance_generale.php';
    $html = ob_get_clean();

    PdfService::generer(
        $html,
        'balance-generale.pdf',
        'A4',
        'landscape'
    );
}


}
