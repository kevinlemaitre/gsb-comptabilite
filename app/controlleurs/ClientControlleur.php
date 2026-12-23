
<?php

require_once __DIR__ . '/../modeles/Client.php';
require_once __DIR__ . '/../modeles/HistoriqueAudit.php';

class ClientControlleur
{
    private PDO $pdo;
    private Client $client;
    private HistoriqueAudit $audit;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->client = new Client($pdo);
        $this->audit = new HistoriqueAudit($pdo);
    }

    public function index()
    {
        $titre = 'Liste des clients';

        if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $csrfToken = $_SESSION['csrf_token'];

        // Récupération du filtre demandé
        $statut = $_GET['statut'] ?? 'tous';

        // Vérification de la valeur du filtre
        if (!in_array($statut, ['tous', 'actif', 'inactif'], true)) {
            $statut = 'tous';
        }

        // Récupération des clients selon le filtre
        $clients = $this->client->obtenirTous(
        $statut === 'tous' ? null : $statut
        );
        // Récupération des statistiques des clients
        $statistiques = $this->client->obtenirStatistiques();
        $statutSelectionne = $statut;

        ob_start();

        require __DIR__ . '/../vues/clients/index.php';

        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }


    
public function creer()
{
    $titre = 'Ajouter un client';

    $messageSucces = $_SESSION['message_succes'] ?? null;

    // Le message ne doit apparaître qu'une seule fois
    unset($_SESSION['message_succes']);

    // Génération du jeton CSRF
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrfToken = $_SESSION['csrf_token'];

    $erreurs = [];

    $donnees = [
        'nom_client' => '',
        'prenom_client' => '',
        'email_client' => '',
        'telephone_client' => '',
        'adresse_client' => '',
        'code_postal_client' => '',
        'ville_client' => ''
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Vérification du jeton CSRF
        if (
            !isset($_POST['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            die('Erreur : jeton de sécurité invalide.');
        }

        foreach ($donnees as $champ => $valeur) {
            $donnees[$champ] = trim($_POST[$champ] ?? '');
        }

        if ($donnees['nom_client'] === '') {
            $erreurs[] = 'Le nom est obligatoire.';
        }

        if ($donnees['prenom_client'] === '') {
            $erreurs[] = 'Le prénom est obligatoire.';
        }

        if (
            $donnees['email_client'] !== ''
            && !filter_var($donnees['email_client'], FILTER_VALIDATE_EMAIL)
        ) {
            $erreurs[] = 'L’adresse email est invalide.';
        }

        if (
            $donnees['code_postal_client'] !== ''
            && !preg_match('/^[0-9]{5}$/', $donnees['code_postal_client'])
        ) {
            $erreurs[] = 'Le code postal doit contenir 5 chiffres.';
        }

        if (empty($erreurs)) {
            $this->pdo->beginTransaction();

            try {
                if (!$this->client->ajouter($donnees)) {
                    throw new RuntimeException('La création du client a échoué.');
                }

                $idClient = (int) $this->pdo->lastInsertId();

                if (!$this->audit->enregistrer(
                    'CREATION',
                    'Création du client',
                    'CLIENT',
                    $idClient,
                    null,
                    $donnees
                )) {
                    throw new RuntimeException('La trace d’audit du client n’a pas pu être enregistrée.');
                }

                $this->pdo->commit();
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                throw $e;
            }

            // Message temporaire de confirmation
            $_SESSION['message_succes'] = 'Le client a été ajouté avec succès !';

            // Renouvellement du jeton CSRF
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: index.php?page=clients');
            exit;
        }
    }

    ob_start();

    require __DIR__ . '/../vues/clients/creer.php';

    $contenu = ob_get_clean();

    require __DIR__ . '/../vues/layouts/main.php';
}

public function modifier()
{
    $titre = 'Modifier un client';
    $erreurs = [];

    // Vérification de l'identifiant
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        header('Location: index.php?page=clients');
        exit;
    }

    // Récupération du client
    $client = $this->client->obtenirParId($id);

    if (!$client) {
        header('Location: index.php?page=clients');
        exit;
    }

    // Préparation des données du formulaire
    $donnees = $client;

    // Création du jeton CSRF
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrf_token'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Vérification CSRF
        if (
            !isset($_POST['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            die('Erreur : jeton de sécurité invalide.');
        }

        // Récupération des données
        foreach ($donnees as $champ => $valeur) {
            if (array_key_exists($champ, $_POST)) {
                $donnees[$champ] = trim($_POST[$champ]);
            }
        }

        // Validations
        if ($donnees['nom_client'] === '') {
            $erreurs[] = 'Le nom est obligatoire.';
        }

        if ($donnees['prenom_client'] === '') {
            $erreurs[] = 'Le prénom est obligatoire.';
        }

        if (
            $donnees['email_client'] !== ''
            && !filter_var($donnees['email_client'], FILTER_VALIDATE_EMAIL)
        ) {
            $erreurs[] = 'L’adresse email est invalide.';
        }

        if (
            $donnees['code_postal_client'] !== ''
            && !preg_match('/^[0-9]{5}$/', $donnees['code_postal_client'])
        ) {
            $erreurs[] = 'Le code postal doit contenir 5 chiffres.';
        }

        // Mise à jour du client
        if (empty($erreurs)) {
            $this->pdo->beginTransaction();

            try {
                if (!$this->client->modifier($id, $donnees)) {
                    throw new RuntimeException('La modification du client a échoué.');
                }

                if (!$this->audit->enregistrer(
                    'MODIFICATION',
                    'Modification du client',
                    'CLIENT',
                    $id,
                    $client,
                    $donnees
                )) {
                    throw new RuntimeException('La trace d’audit du client n’a pas pu être enregistrée.');
                }

                $this->pdo->commit();
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                throw $e;
            }

            $_SESSION['message_succes'] = 'Le client a été modifié avec succès !';

            // Renouvellement du jeton CSRF
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: index.php?page=clients');
            exit;
        }
    }

    ob_start();

    require __DIR__ . '/../vues/clients/modifier.php';

    $contenu = ob_get_clean();

    require __DIR__ . '/../vues/layouts/main.php';
}

// Activer un client
public function activer()
{
    $this->changerStatutClient(true);
}

// Désactiver un client
public function desactiver()
{
    $this->changerStatutClient(false);
}

// Méthode commune pour gérer le changement de statut
private function changerStatutClient(bool $actif)
{
    // Vérification de l'identifiant
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        header('Location: index.php?page=clients');
        exit;
    }

    // Vérification du jeton CSRF
    if (
        $_SERVER['REQUEST_METHOD'] !== 'POST'
        || !isset($_POST['csrf_token'])
        || !isset($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Erreur : requête invalide ou jeton de sécurité incorrect.');
    }

    // Vérifier que le client existe
    $client = $this->client->obtenirParId($id);

    if (!$client) {
        header('Location: index.php?page=clients');
        exit;
    }

    $ancienStatut = (bool) $client['actif_client'];
    $nouveauStatut = $actif;

    $this->pdo->beginTransaction();

    try {
        $modificationReussie = $actif
            ? $this->client->activer($id)
            : $this->client->desactiver($id);

        if (!$modificationReussie) {
            throw new RuntimeException('Le changement de statut du client a échoué.');
        }

        if (!$this->audit->enregistrer(
            'CHANGEMENT_STATUT',
            'Changement du statut du client',
            'CLIENT',
            $id,
            ['actif_client' => $ancienStatut],
            ['actif_client' => $nouveauStatut]
        )) {
            throw new RuntimeException('La trace d’audit du client n’a pas pu être enregistrée.');
        }

        $this->pdo->commit();
    } catch (Throwable $e) {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        throw $e;
    }

    if ($actif) {
        $_SESSION['message_succes'] = 'Le client a été réactivé.';
    } else {
        $_SESSION['message_succes'] = 'Le client a été désactivé.';
    }

    // Renouveler le jeton CSRF
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    header('Location: index.php?page=clients');
    exit;
}

}
