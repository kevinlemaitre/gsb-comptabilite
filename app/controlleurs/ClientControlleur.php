
<?php

require_once __DIR__ . '/../modeles/Client.php';

class ClientControlleur
{
    private Client $client;

    public function __construct(PDO $pdo)
    {
        $this->client = new Client($pdo);
    }

    public function index()
    {
        $titre = 'Liste des clients';

        // Récupération de tous les clients
        $clients = $this->client->obtenirTous();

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
            $this->client->ajouter($donnees);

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

}
