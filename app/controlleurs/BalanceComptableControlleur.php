
<?php

require_once __DIR__ . '/../modeles/EcritureComptable.php';

class BalanceComptableControlleur
{
    private EcritureComptable $ecriture;

    public function __construct(PDO $pdo)
    {
        $this->ecriture = new EcritureComptable($pdo);
    }

    public function index(): void
    {
        $balance = $this->ecriture->obtenirBalanceGenerale();

        $totalDebitCentimes = 0;
        $totalCreditCentimes = 0;
        $totalSoldeDebiteurCentimes = 0;
        $totalSoldeCrediteurCentimes = 0;

        foreach ($balance as &$compte) {
            $debit = Montant::versCentimes((string) $compte['total_debit']);
            $credit = Montant::versCentimes((string) $compte['total_credit']);
            $soldeDebiteur = max(0, $debit - $credit);
            $soldeCrediteur = max(0, $credit - $debit);

            $compte['solde_debiteur'] = Montant::enDecimal($soldeDebiteur);
            $compte['solde_crediteur'] = Montant::enDecimal($soldeCrediteur);

            $totalDebitCentimes = Montant::ajouterCentimes(
                $totalDebitCentimes,
                $debit
            );
            $totalCreditCentimes = Montant::ajouterCentimes(
                $totalCreditCentimes,
                $credit
            );

            $totalSoldeDebiteurCentimes = Montant::ajouterCentimes(
                $totalSoldeDebiteurCentimes,
                $soldeDebiteur
            );
            $totalSoldeCrediteurCentimes = Montant::ajouterCentimes(
                $totalSoldeCrediteurCentimes,
                $soldeCrediteur
            );
        }

        unset($compte);

        $totalDebit = Montant::enDecimal($totalDebitCentimes);
        $totalCredit = Montant::enDecimal($totalCreditCentimes);
        $totalSoldeDebiteur = Montant::enDecimal($totalSoldeDebiteurCentimes);
        $totalSoldeCrediteur = Montant::enDecimal($totalSoldeCrediteurCentimes);
        $equilibree = $totalDebitCentimes === $totalCreditCentimes;

        $titre = 'Balance générale';

        ob_start();
        require __DIR__ . '/../vues/ecritures/balance.php';
        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }
}
