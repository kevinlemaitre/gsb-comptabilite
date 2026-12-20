
<?php

require_once __DIR__ . '/../modeles/EcritureComptable.php';
require_once __DIR__ . '/../modeles/CompteComptable.php';

class GrandLivreControlleur
{
    private EcritureComptable $ecriture;
    private CompteComptable $compte;

    public function __construct(PDO $pdo)
    {
        $this->ecriture = new EcritureComptable($pdo);
        $this->compte = new CompteComptable($pdo);
    }

    public function index(): void
    {
        $comptes = $this->compte->obtenirTous();
        $mouvements = [];
        $compteSelectionne = null;

        $idCompte = filter_input(INPUT_GET, 'id_compte', FILTER_VALIDATE_INT);

        if ($idCompte) {
            $compteSelectionne = $this->compte->obtenirParId($idCompte);

            if ($compteSelectionne) {
                $mouvements = $this->ecriture->obtenirGrandLivreParCompte($idCompte);
            }
        }

        $titre = 'Grand livre comptable';

        ob_start();
        require __DIR__ . '/../vues/ecritures/grand_livre.php';
        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }
}
