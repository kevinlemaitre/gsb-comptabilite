
<?php

require_once __DIR__ . '/../modeles/ExerciceComptable.php';

class ExerciceComptableControlleur
{
    private PDO $pdo;
    private ExerciceComptable $exercice;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->exercice = new ExerciceComptable($pdo);
    }

    private function rediriger(): void
    {
        header('Location: index.php?page=exercices');
        exit;
    }

    private function verifierCSRF(): void
    {
        if (
            !isset($_POST['csrf_token'], $_SESSION['csrf_token'])
            || !hash_equals(
                $_SESSION['csrf_token'],
                $_POST['csrf_token']
            )
        ) {
            http_response_code(403);
            exit('Jeton de sécurité invalide.');
        }
    }

    private function afficher(string $vue, array $donnees = []): void
    {
        extract($donnees);

        ob_start();
        require __DIR__ . '/../vues/exercices/' . $vue . '.php';
        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }

    public function index(): void
    {
        $recherche = trim($_GET['recherche'] ?? '');

        $exercices = $this->exercice->obtenirTous($recherche);

        $titre = 'Gestion des exercices comptables';

        $this->afficher('index', [
            'exercices' => $exercices,
            'recherche' => $recherche,
            'titre' => $titre
        ]);
    }

    public function creer(): void
    {
        $titre = 'Créer un exercice comptable';
        $erreurs = [];
        $donnees = [
            'libelle_exercice' => '',
            'date_debut' => '',
            'date_fin' => ''
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCSRF();

            $donnees['libelle_exercice'] =
                trim($_POST['libelle_exercice'] ?? '');

            $donnees['date_debut'] =
                trim($_POST['date_debut'] ?? '');

            $donnees['date_fin'] =
                trim($_POST['date_fin'] ?? '');

            if ($donnees['libelle_exercice'] === '') {
                $erreurs[] = 'Le libellé est obligatoire.';
            }

            if (
                strlen($donnees['libelle_exercice']) > 100
            ) {
                $erreurs[] = 'Le libellé ne doit pas dépasser 100 caractères.';
            }

            $debut = DateTime::createFromFormat(
                '!Y-m-d',
                $donnees['date_debut']
            );

            $fin = DateTime::createFromFormat(
                '!Y-m-d',
                $donnees['date_fin']
            );

            if (
                !$debut ||
                $debut->format('Y-m-d') !== $donnees['date_debut']
            ) {
                $erreurs[] = 'La date de début est invalide.';
            }

            if (
                !$fin ||
                $fin->format('Y-m-d') !== $donnees['date_fin']
            ) {
                $erreurs[] = 'La date de fin est invalide.';
            }

            if ($debut && $fin && $fin < $debut) {
                $erreurs[] = 'La date de fin doit être postérieure ou égale à la date de début.';
            }

            if (
                empty($erreurs) &&
                $this->exercice->verifierChevauchement(
                    $donnees['date_debut'],
                    $donnees['date_fin']
                )
            ) {
                $erreurs[] = 'Cette période chevauche un exercice existant.';
            }

            if (empty($erreurs)) {
                $this->exercice->ajouter($donnees);

                $_SESSION['message'] = [
                    'type' => 'success',
                    'texte' => 'Exercice comptable créé avec succès.'
                ];

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $this->rediriger();
            }
        }

        $this->afficher('creer', compact(
            'titre',
            'erreurs',
            'donnees'
        ));
    }

    public function modifier(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            $this->rediriger();
        }

        $exercice = $this->exercice->obtenirParId($id);

        if (!$exercice || $exercice['statut_exercice'] === 'CLOTURE') {
            $_SESSION['message'] = [
                'type' => 'error',
                'texte' => 'Cet exercice est introuvable ou clôturé.'
            ];

            $this->rediriger();
        }

        $titre = 'Modifier un exercice comptable';
        $erreurs = [];
        $donnees = $exercice;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCSRF();

            $donnees['libelle_exercice'] =
                trim($_POST['libelle_exercice'] ?? '');

            $donnees['date_debut'] =
                trim($_POST['date_debut'] ?? '');

            $donnees['date_fin'] =
                trim($_POST['date_fin'] ?? '');

            if ($donnees['libelle_exercice'] === '') {
                $erreurs[] = 'Le libellé est obligatoire.';
            }

            if (strlen($donnees['libelle_exercice']) > 100) {
                $erreurs[] = 'Le libellé ne doit pas dépasser 100 caractères.';
            }

            $debut = DateTime::createFromFormat(
                '!Y-m-d',
                $donnees['date_debut']
            );

            $fin = DateTime::createFromFormat(
                '!Y-m-d',
                $donnees['date_fin']
            );

            if (
                !$debut ||
                $debut->format('Y-m-d') !== $donnees['date_debut']
            ) {
                $erreurs[] = 'La date de début est invalide.';
            }

            if (
                !$fin ||
                $fin->format('Y-m-d') !== $donnees['date_fin']
            ) {
                $erreurs[] = 'La date de fin est invalide.';
            }

            if ($debut && $fin && $fin < $debut) {
                $erreurs[] = 'La date de fin doit être postérieure ou égale à la date de début.';
            }

            if (
                empty($erreurs) &&
                $this->exercice->verifierChevauchement(
                    $donnees['date_debut'],
                    $donnees['date_fin'],
                    $id
                )
            ) {
                $erreurs[] = 'Cette période chevauche un exercice existant.';
            }

            if (empty($erreurs)) {
                $this->exercice->modifier($id, $donnees);

                $_SESSION['message'] = [
                    'type' => 'success',
                    'texte' => 'Exercice modifié avec succès.'
                ];

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $this->rediriger();
            }
        }

        $this->afficher('modifier', compact(
            'titre',
            'erreurs',
            'donnees',
            'id'
        ));
    }

    public function changerStatut(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->rediriger();
        }

        $this->verifierCSRF();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $statut = $_POST['statut'] ?? '';

        if (!$id || !in_array($statut, ['OUVERT', 'INACTIF'], true)) {
            $this->rediriger();
        }

        $exercice = $this->exercice->obtenirParId($id);

        if (!$exercice || $exercice['statut_exercice'] === 'CLOTURE') {
            $_SESSION['message'] = [
                'type' => 'error',
                'texte' => 'Impossible de modifier le statut de cet exercice.'
            ];

            $this->rediriger();
        }

        $this->exercice->changerStatut($id, $statut);

        $_SESSION['message'] = [
            'type' => 'success',
            'texte' => 'Statut de l’exercice modifié.'
        ];

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $this->rediriger();
    }

    
public function cloturer(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->rediriger();
    }

    $this->verifierCSRF();

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (!$id) {
        $this->rediriger();
    }

    $exercice = $this->exercice->obtenirParId($id);

    if (!$exercice || $exercice['statut_exercice'] !== 'OUVERT') {
        $_SESSION['message'] = [
            'type' => 'error',
            'texte' => 'Seul un exercice ouvert peut être clôturé.'
        ];

        $this->rediriger();
    }

    try {
        $this->exercice->cloturer($id);
    } catch (DomainException $exception) {
        $_SESSION['message'] = [
            'type' => 'error',
            'texte' => $exception->getMessage()
        ];

        $this->rediriger();
    }

    // Enregistrement dans l'historique d'audit
    require_once __DIR__ . '/../modeles/HistoriqueAudit.php';

    $audit = new HistoriqueAudit($this->pdo);

    $audit->enregistrer(
        'CLOTURE',
        'Clôture de l’exercice comptable ' . $exercice['libelle_exercice'],
        'EXERCICE_COMPTABLE',
        (int) $id,
        ['statut' => 'OUVERT'],
        ['statut' => 'CLOTURE']
    );

    $_SESSION['message'] = [
        'type' => 'success',
        'texte' => 'Exercice comptable clôturé.'
    ];

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $this->rediriger();
}

}
