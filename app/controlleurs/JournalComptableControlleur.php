
<?php

require_once __DIR__ . '/../modeles/JournalComptable.php';
require_once __DIR__ . '/../modeles/HistoriqueAudit.php';

class JournalComptableControlleur
{
    private PDO $pdo;
    private JournalComptable $journal;
    private HistoriqueAudit $audit;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->journal = new JournalComptable($pdo);
        $this->audit = new HistoriqueAudit($pdo);
    }

    
public function index(): void
{
    $recherche = trim($_GET['recherche'] ?? '');

    $journaux = $this->journal->obtenirTous($recherche);

    $titre = 'Gestion des journaux comptables';

    ob_start();

    require __DIR__ . '/../vues/journaux/index.php';

    $contenu = ob_get_clean();

    require __DIR__ . '/../vues/layouts/main.php';
}


    // Ajouter un journal
    public function creer(): void
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $erreurs = [];
        $csrfToken = $_SESSION['csrf_token'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $token = $_POST['csrf_token'] ?? '';

            if (
                !is_string($token) ||
                !hash_equals($_SESSION['csrf_token'], $token)
            ) {
                die('Requête invalide.');
            }

            $code = strtoupper(trim($_POST['code_journal'] ?? ''));
            $libelle = trim($_POST['libelle_journal'] ?? '');
            $type = trim($_POST['type_journal'] ?? '');

            if ($code === '' || strlen($code) > 10) {
                $erreurs[] = 'Le code est obligatoire (10 caractères maximum).';
            }

            if ($libelle === '' || strlen($libelle) > 100) {
                $erreurs[] = 'Le libellé est obligatoire (100 caractères maximum).';
            }

            if ($type === '' || strlen($type) > 50) {
                $erreurs[] = 'Le type est obligatoire (50 caractères maximum).';
            }

            if (empty($erreurs)) {
                try {
                    $this->pdo->beginTransaction();

                    $donnees = [
                        'code_journal' => $code,
                        'libelle_journal' => $libelle,
                        'type_journal' => $type
                    ];

                    if (!$this->journal->ajouter($donnees)) {
                        throw new RuntimeException('La création du journal comptable a échoué.');
                    }

                    $idJournal = (int) $this->pdo->lastInsertId();

                    if (!$this->audit->enregistrer(
                        'CREATION',
                        'Création du journal comptable',
                        'JOURNAL_COMPTABLE',
                        $idJournal,
                        null,
                        $donnees
                    )) {
                        throw new RuntimeException('La trace d’audit du journal comptable n’a pas pu être enregistrée.');
                    }

                    $this->pdo->commit();

                    $_SESSION['message_succes'] = 'Journal ajouté avec succès.';
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header('Location: index.php?page=journaux');
                    exit;

                } catch (Throwable $e) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }

                    if (!($e instanceof PDOException)) {
                        throw $e;
                    }

                    $erreurs[] = 'Ce code journal existe déjà ou une erreur est survenue.';
                }
            }

            $csrfToken = $_SESSION['csrf_token'];
        }

        $titre = 'Ajouter un journal comptable';

        ob_start();

        require __DIR__ . '/../vues/journaux/creer.php';

        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }


public function modifier(): void
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$id) {
        header('Location: index.php?page=journaux');
        exit;
    }

    $journal = $this->journal->obtenirParId($id);

    if (!$journal) {
        $_SESSION['message_succes'] = 'Journal introuvable.';
        header('Location: index.php?page=journaux');
        exit;
    }

    $erreurs = [];

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrf_token'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            die('Requête invalide.');
        }

        $code = strtoupper(trim($_POST['code_journal'] ?? ''));
        $libelle = trim($_POST['libelle_journal'] ?? '');
        $type = trim($_POST['type_journal'] ?? '');

        if ($code === '' || strlen($code) > 10) {
            $erreurs[] = 'Le code est obligatoire (10 caractères maximum).';
        }

        if ($libelle === '' || strlen($libelle) > 100) {
            $erreurs[] = 'Le libellé est obligatoire (100 caractères maximum).';
        }

        if ($type === '' || strlen($type) > 50) {
            $erreurs[] = 'Le type est obligatoire (50 caractères maximum).';
        }

        if (empty($erreurs)) {
            try {
                $this->pdo->beginTransaction();

                $donnees = [
                    'code_journal' => $code,
                    'libelle_journal' => $libelle,
                    'type_journal' => $type
                ];

                if (!$this->journal->modifier($id, $donnees)) {
                    throw new RuntimeException('La modification du journal comptable a échoué.');
                }

                if (!$this->audit->enregistrer(
                    'MODIFICATION',
                    'Modification du journal comptable',
                    'JOURNAL_COMPTABLE',
                    $id,
                    $journal,
                    $donnees
                )) {
                    throw new RuntimeException('La trace d’audit du journal comptable n’a pas pu être enregistrée.');
                }

                $this->pdo->commit();

                $_SESSION['message_succes'] = 'Journal modifié avec succès.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: index.php?page=journaux');
                exit;

            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                if (!($e instanceof PDOException)) {
                    throw $e;
                }

                $erreurs[] = 'Ce code journal existe déjà ou une erreur est survenue.';
            }
        }

        $journal['code_journal'] = $code;
        $journal['libelle_journal'] = $libelle;
        $journal['type_journal'] = $type;

        $csrfToken = $_SESSION['csrf_token'];
    }

    $titre = 'Modifier un journal comptable';

    ob_start();

    require __DIR__ . '/../vues/journaux/modifier.php';

    $contenu = ob_get_clean();

    require __DIR__ . '/../vues/layouts/main.php';
}


public function changerStatut(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: index.php?page=journaux');
        exit;
    }

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $token = $_POST['csrf_token'] ?? '';

    // Vérification du jeton CSRF
    if (
        !isset($_SESSION['csrf_token']) ||
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        die('Requête invalide.');
    }

    if (!$id) {
        die('Identifiant de journal invalide.');
    }

    // Vérifier que le journal existe
    $journal = $this->journal->obtenirParId($id);

    if (!$journal) {
        die('Journal comptable introuvable.');
    }

    // Inverser le statut actuel
    $nouvelEtat = !(bool) $journal['actif_journal'];

    try {
        $this->pdo->beginTransaction();

        if (!$this->journal->changerStatut($id, $nouvelEtat)) {
            throw new RuntimeException('Le changement de statut du journal a échoué.');
        }

        if (!$this->audit->enregistrer(
            'CHANGEMENT_STATUT',
            'Changement du statut du journal comptable',
            'JOURNAL_COMPTABLE',
            $id,
            ['actif_journal' => (bool) $journal['actif_journal']],
            ['actif_journal' => $nouvelEtat]
        )) {
            throw new RuntimeException('La trace d’audit du journal comptable n’a pas pu être enregistrée.');
        }

        $this->pdo->commit();

        $_SESSION['message_succes'] = $nouvelEtat
            ? 'Journal réactivé avec succès.'
            : 'Journal désactivé avec succès.';

        // Renouveler le jeton CSRF
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        header('Location: index.php?page=journaux');
        exit;

    } catch (Throwable $e) {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        if (!($e instanceof PDOException)) {
            throw $e;
        }

        die('Une erreur est survenue lors du changement de statut.');
    }
}

}
