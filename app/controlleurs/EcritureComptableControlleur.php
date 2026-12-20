
<?php

require_once __DIR__ . '/../modeles/EcritureComptable.php';

class EcritureComptableControlleur
{
    private EcritureComptable $modele;

    public function __construct(PDO $pdo)
    {
        $this->modele = new EcritureComptable($pdo);
    }

    /**
     * Affiche la liste des écritures comptables.
     */
    public function index(): void
    {
        $ecritures = $this->modele->obtenirToutes();

        $this->afficher('index', [
            'ecritures' => $ecritures
        ]);
    }

    /**
     * Affiche le détail d'une écriture.
     */
    public function details(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            $this->rediriger('ecritures');
        }

        $ecriture = $this->modele->obtenirParId((int) $id);

        if (!$ecriture) {
            $_SESSION['message_flash'] = [
                'type' => 'erreur',
                'texte' => 'Écriture comptable introuvable.'
            ];

            $this->rediriger('ecritures');
        }

        $lignes = $this->modele->obtenirLignes((int) $id);
        $totaux = $this->modele->calculerTotaux((int) $id);
        $estEquilibree = $this->modele->estEquilibree((int) $id);

        $this->afficher('details', [
            'ecriture' => $ecriture,
            'lignes' => $lignes,
            'totaux' => $totaux,
            'estEquilibree' => $estEquilibree
        ]);
    }

    /**
     * Affiche une vue avec le layout principal.
     */
    private function afficher(string $vue, array $donnees = []): void
    {
    extract($donnees);

    ob_start();
    require __DIR__ . '/../vues/ecritures/' . $vue . '.php';
    $contenu = ob_get_clean();

    require __DIR__ . '/../vues/layouts/main.php';
    }

    /**
     * Redirige vers une route.
     */
    private function rediriger(string $route): void
    {
        header('Location: index.php?page=' . urlencode($route));
        exit;
    }

    
public function valider(): void
{
    // Vérification de la méthode HTTP
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->rediriger('ecritures');
    }

    // Vérification du jeton CSRF
    if (
        empty($_POST['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $_SESSION['message_flash'] = [
            'type' => 'erreur',
            'texte' => 'Requête invalide. Veuillez réessayer.'
        ];

        $this->rediriger('ecritures');
    }

    // Vérification de l'identifiant
    $id = filter_input(INPUT_POST, 'id_ecriture', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        $this->rediriger('ecritures');
    }

    // Validation de l'écriture
    $resultat = $this->modele->valider((int) $id);

    // Enregistrement dans l'historique si validation réussie
    if ($resultat['succes']) {

        require_once __DIR__ . '/../modeles/HistoriqueAudit.php';

        $audit = new HistoriqueAudit($this->pdo);

        $audit->enregistrer(
            'VALIDATION',
            'Validation de l’écriture comptable ' . $id,
            'ECRITURE_COMPTABLE',
            (int) $id,
            ['statut' => 'BROUILLON'],
            ['statut' => 'VALIDE']
        );
    }

    // Message flash
    $_SESSION['message_flash'] = [
        'type' => $resultat['succes'] ? 'succes' : 'erreur',
        'texte' => $resultat['message']
    ];

    $this->rediriger('ecritures');
}

}
