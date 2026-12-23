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

    $totalDebitCentimes = 0;
    $totalCreditCentimes = 0;
    $totalSoldeDebiteurCentimes = 0;
    $totalSoldeCrediteurCentimes = 0;

    foreach ($balance as &$ligne) {
        $debit = Montant::versCentimes((string) $ligne['total_debit']);
        $credit = Montant::versCentimes((string) $ligne['total_credit']);
        $soldeDebiteur = max(0, $debit - $credit);
        $soldeCrediteur = max(0, $credit - $debit);

        $ligne['solde_debiteur'] = Montant::enDecimal($soldeDebiteur);
        $ligne['solde_crediteur'] = Montant::enDecimal($soldeCrediteur);

        $totalDebitCentimes = Montant::ajouterCentimes($totalDebitCentimes, $debit);
        $totalCreditCentimes = Montant::ajouterCentimes($totalCreditCentimes, $credit);

        $totalSoldeDebiteurCentimes = Montant::ajouterCentimes(
            $totalSoldeDebiteurCentimes,
            $soldeDebiteur
        );
        $totalSoldeCrediteurCentimes = Montant::ajouterCentimes(
            $totalSoldeCrediteurCentimes,
            $soldeCrediteur
        );
    }

    unset($ligne);

    $totalDebit = Montant::enDecimal($totalDebitCentimes);
    $totalCredit = Montant::enDecimal($totalCreditCentimes);
    $totalSoldeDebiteur = Montant::enDecimal($totalSoldeDebiteurCentimes);
    $totalSoldeCrediteur = Montant::enDecimal($totalSoldeCrediteurCentimes);
    $equilibree = $totalDebitCentimes === $totalCreditCentimes;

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
