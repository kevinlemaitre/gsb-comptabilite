
<?php

require_once __DIR__ . '/../modeles/CompteComptable.php';
require_once __DIR__ . '/../modeles/HistoriqueAudit.php';

class CompteComptableControlleur
{
    private PDO $pdo;
    private CompteComptable $compte;
    private HistoriqueAudit $audit;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->compte = new CompteComptable($pdo);
        $this->audit = new HistoriqueAudit($pdo);
    }

    // Afficher les comptes comptables
    public function index()
    {
        $titre = 'Plan Comptable Général';

        $classe = filter_input(INPUT_GET, 'classe', FILTER_VALIDATE_INT);
        $recherche = trim($_GET['recherche'] ?? '');

        if ($classe !== false && ($classe < 1 || $classe > 7)) {
            $classe = null;
        }

        $comptes = $this->compte->obtenirTous(
            $classe ?: null,
            $recherche
        );

        ob_start();

        require __DIR__ . '/../vues/comptes/index.php';

        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }


public function creer()
{
    $titre = 'Ajouter un compte comptable';
    $erreurs = [];

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrf_token'];

    // Récupération des comptes existants
    $comptesParents = $this->compte->obtenirTous();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (
            !isset($_POST['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            die('Erreur : jeton de sécurité invalide.');
        }

        $numero = trim($_POST['numero_compte'] ?? '');
        $libelle = trim($_POST['libelle_compte'] ?? '');
        $classe = filter_var(
            $_POST['classe'] ?? null,
            FILTER_VALIDATE_INT
        );
        $parent = trim($_POST['compte_parent'] ?? '');

        if ($numero === '') {
            $erreurs[] = 'Le numéro du compte est obligatoire.';
        }

        if ($libelle === '') {
            $erreurs[] = 'Le libellé du compte est obligatoire.';
        }

        if ($classe === false || $classe < 1 || $classe > 7) {
            $erreurs[] = 'La classe doit être comprise entre 1 et 7.';
        }

        if (empty($erreurs)) {
            try {
                $this->pdo->beginTransaction();

                $donnees = [
                    'numero_compte' => $numero,
                    'libelle_compte' => $libelle,
                    'classe' => $classe,
                    'compte_parent' => $parent !== '' ? $parent : null
                ];

                if (!$this->compte->ajouter($donnees)) {
                    throw new RuntimeException('La création du compte comptable a échoué.');
                }

                $idCompte = (int) $this->pdo->lastInsertId();

                if (!$this->audit->enregistrer(
                    'CREATION',
                    'Création du compte comptable',
                    'COMPTE_COMPTABLE',
                    $idCompte,
                    null,
                    $donnees
                )) {
                    throw new RuntimeException('La trace d’audit du compte comptable n’a pas pu être enregistrée.');
                }

                $this->pdo->commit();

                $_SESSION['message_succes'] = 'Le compte comptable a été ajouté.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: index.php?page=comptes');
                exit;

            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                if (!($e instanceof PDOException)) {
                    throw $e;
                }

                $erreurs[] = 'Impossible d’ajouter ce compte. Vérifiez son numéro et son compte parent.';
            }
        }
    }

    ob_start();

    require __DIR__ . '/../vues/comptes/creer.php';

    $contenu = ob_get_clean();

    require __DIR__ . '/../vues/layouts/main.php';
}


public function modifier()
{
    $titre = 'Modifier un compte comptable';
    $erreurs = [];

    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        header('Location: index.php?page=comptes');
        exit;
    }

    $compte = $this->compte->obtenirParId($id);

    if (!$compte) {
        header('Location: index.php?page=comptes');
        exit;
    }

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrf_token'];

    $comptesParents = $this->compte->obtenirTous();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (
            !isset($_POST['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            die('Erreur : jeton de sécurité invalide.');
        }

        $numero = trim($_POST['numero_compte'] ?? '');
        $libelle = trim($_POST['libelle_compte'] ?? '');
        $classe = filter_var(
            $_POST['classe'] ?? null,
            FILTER_VALIDATE_INT
        );
        $parent = trim($_POST['compte_parent'] ?? '');

        if ($numero === '') {
            $erreurs[] = 'Le numéro du compte est obligatoire.';
        }

        if ($libelle === '') {
            $erreurs[] = 'Le libellé du compte est obligatoire.';
        }

        if ($classe === false || $classe < 1 || $classe > 7) {
            $erreurs[] = 'La classe doit être comprise entre 1 et 7.';
        }

        if ($parent !== $numero && $parent !== '') {
            // Le compte ne peut pas être son propre parent.
        } elseif ($parent === $numero) {
            $erreurs[] = 'Un compte ne peut pas être son propre parent.';
        }

        if (
            empty($erreurs)
            && $this->compte->estUtiliseDansEcritures($id)
        ) {
            $erreurs[] = 'Ce compte est utilisé dans une écriture et ne peut plus être modifié.';
        }

        if (empty($erreurs)) {
            try {
                $this->pdo->beginTransaction();

                $donnees = [
                    'numero_compte' => $numero,
                    'libelle_compte' => $libelle,
                    'classe' => $classe,
                    'compte_parent' => $parent !== '' ? $parent : null
                ];

                if (!$this->compte->modifier($id, $donnees)) {
                    throw new RuntimeException('La modification du compte comptable a échoué.');
                }

                if (!$this->audit->enregistrer(
                    'MODIFICATION',
                    'Modification du compte comptable',
                    'COMPTE_COMPTABLE',
                    $id,
                    $compte,
                    $donnees
                )) {
                    throw new RuntimeException('La trace d’audit du compte comptable n’a pas pu être enregistrée.');
                }

                $this->pdo->commit();

                $_SESSION['message_succes'] = 'Le compte comptable a été modifié.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: index.php?page=comptes');
                exit;

            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                if ($e instanceof DomainException) {
                    $erreurs[] = $e->getMessage();
                } elseif (!($e instanceof PDOException)) {
                    throw $e;
                } else {
                    $erreurs[] = 'Impossible de modifier ce compte. Vérifiez son numéro et son compte parent.';
                }
            }
        }

        // Conserver les valeurs saisies en cas d'erreur.
        $compte['numero_compte'] = $numero;
        $compte['libelle_compte'] = $libelle;
        $compte['classe'] = $classe !== false ? $classe : '';
        $compte['compte_parent'] = $parent;
    }

    ob_start();

    require __DIR__ . '/../vues/comptes/modifier.php';

    $contenu = ob_get_clean();

    require __DIR__ . '/../vues/layouts/main.php';
}


public function changerStatut(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: index.php?page=comptes');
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
        die('Identifiant de compte invalide.');
    }

    // Vérifier que le compte existe
    $compte = $this->compte->obtenirParId($id);

    if (!$compte) {
        die('Compte comptable introuvable.');
    }

    // Inverser le statut actuel
    $nouvelEtat = !(bool) $compte['actif_compte'];

    try {
        $this->pdo->beginTransaction();

        if (!$this->compte->changerStatut($id, $nouvelEtat)) {
            throw new RuntimeException('Le changement de statut du compte a échoué.');
        }

        if (!$this->audit->enregistrer(
            'CHANGEMENT_STATUT',
            'Changement du statut du compte comptable',
            'COMPTE_COMPTABLE',
            $id,
            ['actif_compte' => (bool) $compte['actif_compte']],
            ['actif_compte' => $nouvelEtat]
        )) {
            throw new RuntimeException('La trace d’audit du compte comptable n’a pas pu être enregistrée.');
        }

        $this->pdo->commit();

        $_SESSION['message_succes'] = $nouvelEtat
            ? 'Compte réactivé avec succès.'
            : 'Compte désactivé avec succès.';

        // Renouveler le jeton CSRF
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        header('Location: index.php?page=comptes');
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
