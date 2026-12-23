
<?php

require_once __DIR__ . '/../modeles/Authentification.php';


class AuthentificationControlleur
{
    private Authentification $authentification;
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->authentification = new Authentification($pdo);
    }


    private function afficher(string $vue, array $donnees = []): void
    {
        extract($donnees);

        ob_start();

        require __DIR__ . '/../vues/authentification/' . $vue . '.php';

        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }

    
public function connexion(): void
{
    if (isset($_SESSION['utilisateur'])) {
        header('Location: index.php?page=accueil');
        exit;
    }

    $erreur = null;
    $email = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (
            !isset($_POST['csrf_token'], $_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            http_response_code(403);
            exit('Jeton de sécurité invalide.');
        }

        $email = trim($_POST['email_utilisateur'] ?? '');
        $motDePasse = $_POST['mot_de_passe'] ?? '';

        $utilisateur = $this->authentification->connecter(
            $email,
            $motDePasse
        );

        if ($utilisateur !== null) {
            session_regenerate_id(true);

            $_SESSION['utilisateur'] = [
                'id_utilisateur' => (int) $utilisateur['id_utilisateur'],
                'nom_utilisateur' => $utilisateur['nom_utilisateur'],
                'prenom_utilisateur' => $utilisateur['prenom_utilisateur'],
                'email_utilisateur' => $utilisateur['email_utilisateur'],
                'role' => $utilisateur['role'],
                'version_session' => $utilisateur['version_session']
            ];

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            // Enregistrement de la connexion dans l'audit
            require_once __DIR__ . '/../modeles/HistoriqueAudit.php';

            $audit = new HistoriqueAudit($this->pdo);

            $audit->enregistrer(
                'CONNEXION',
                'Connexion de l’utilisateur',
                'UTILISATEUR',
                (int) $utilisateur['id_utilisateur']
            );

            header('Location: index.php?page=accueil');
            exit;
        }

        $erreur = 'Adresse e-mail ou mot de passe incorrect.';
    }

    $titre = 'Connexion';

    $this->afficher('connexion', compact(
        'titre',
        'erreur',
        'email'
    ));
}


    
public function deconnexion(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: index.php?page=connexion');
        exit;
    }

    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit('Jeton de sécurité invalide.');
    }

    // Récupération de l'identifiant avant destruction de la session
    $idUtilisateur = (int) (
        $_SESSION['utilisateur']['id_utilisateur'] ?? 0
    );

    // Enregistrement de la déconnexion
    if ($idUtilisateur > 0) {
        require_once __DIR__ . '/../modeles/HistoriqueAudit.php';

        $audit = new HistoriqueAudit($this->pdo);

        $audit->enregistrer(
            'DECONNEXION',
            'Déconnexion de l’utilisateur',
            'UTILISATEUR',
            $idUtilisateur
        );
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parametres = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parametres['path'],
            $parametres['domain'],
            $parametres['secure'],
            $parametres['httponly']
        );
    }

    session_destroy();

    header('Location: index.php?page=connexion');
    exit;
}

}
