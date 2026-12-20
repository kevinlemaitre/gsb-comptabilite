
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

        $totalDebit = 0;
        $totalCredit = 0;
        $totalSoldeDebiteur = 0;
        $totalSoldeCrediteur = 0;

        foreach ($balance as &$compte) {
            $debit = (float) $compte['total_debit'];
            $credit = (float) $compte['total_credit'];

            $compte['solde_debiteur'] = max(0, $debit - $credit);
            $compte['solde_crediteur'] = max(0, $credit - $debit);

            $totalDebit += $debit;
            $totalCredit += $credit;

            $totalSoldeDebiteur += $compte['solde_debiteur'];
            $totalSoldeCrediteur += $compte['solde_crediteur'];
        }

        unset($compte);

        $titre = 'Balance générale';

        ob_start();
        require __DIR__ . '/../vues/ecritures/balance.php';
        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }
}
