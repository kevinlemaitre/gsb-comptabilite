
<?php

require_once __DIR__ . '/../modeles/EcritureComptable.php';
require_once __DIR__ . '/../modeles/ExerciceComptable.php';

class TableauBordControlleur
{
    private EcritureComptable $ecriture;
    private PDO $pdo;

public function __construct(PDO $pdo)
{
    $this->pdo = $pdo;
    $this->ecriture = new EcritureComptable($pdo);
}

    public function index(): void
{
    $exercice = new ExerciceComptable($this->pdo);

    // Récupération des exercices comptables
    $exercices = $exercice->obtenirTous();

    // Récupération de l'exercice sélectionné
    $idExercice = filter_input(INPUT_GET, 'id_exercice', FILTER_VALIDATE_INT);

    // Vérification que l'exercice existe
    $exerciceSelectionne = null;

    if ($idExercice !== null && $idExercice !== false) {
        $exerciceSelectionne = $exercice->obtenirParId($idExercice);
    }

    // Calcul des indicateurs
    if ($exerciceSelectionne !== null) {
        $indicateurs = $this->ecriture->obtenirIndicateursTableauBord($idExercice);
    } else {
        $idExercice = null;
        $indicateurs = $this->ecriture->obtenirIndicateursTableauBord();
    }

    // Calcul des indicateurs des factures
    $indicateursFactures = $this->ecriture->obtenirIndicateursFactures($idExercice);

    $titre = 'Tableau de bord comptable';

    ob_start();
    require __DIR__ . '/../vues/tableau_bord/index.php';
    $contenu = ob_get_clean();

    require __DIR__ . '/../vues/layouts/main.php';
}
}
