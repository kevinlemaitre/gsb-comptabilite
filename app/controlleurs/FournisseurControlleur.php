<?php

require_once __DIR__ . '/../modeles/Fournisseur.php';

class FournisseurControlleur
{
    private Fournisseur $fournisseur;

    public function __construct(PDO $pdo)
    {
        $this->fournisseur = new Fournisseur($pdo);
    }

    // Afficher la liste des fournisseurs
    public function index()
    {
        $titre = 'Liste des fournisseurs';

        $fournisseurs = $this->fournisseur->obtenirTous();

        ob_start();

        require __DIR__ . '/../vues/fournisseurs/index.php';

        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }


public function creer()
{
    $titre = 'Ajouter un fournisseur';
    $erreurs = [];

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrf_token'];

    $donnees = [
        'raison_sociale' => '',
        'siret' => '',
        'email_fournisseur' => '',
        'telephone_fournisseur' => '',
        'adresse_fournisseur' => '',
        'code_postal_fournisseur' => '',
        'ville_fournisseur' => ''
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (
            !isset($_POST['csrf_token'])
            || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            die('Erreur : jeton de sécurité invalide.');
        }

        foreach ($donnees as $champ => $valeur) {
            $donnees[$champ] = trim($_POST[$champ] ?? '');
        }

        if ($donnees['raison_sociale'] === '') {
            $erreurs[] = 'La raison sociale est obligatoire.';
        }

        if (
            $donnees['siret'] !== ''
            && !preg_match('/^[0-9]{14}$/', $donnees['siret'])
        ) {
            $erreurs[] = 'Le SIRET doit contenir 14 chiffres.';
        }

        if (
            $donnees['email_fournisseur'] !== ''
            && !filter_var($donnees['email_fournisseur'], FILTER_VALIDATE_EMAIL)
        ) {
            $erreurs[] = 'L’adresse email est invalide.';
        }

        if (
            $donnees['code_postal_fournisseur'] !== ''
            && !preg_match('/^[0-9]{5}$/', $donnees['code_postal_fournisseur'])
        ) {
            $erreurs[] = 'Le code postal doit contenir 5 chiffres.';
        }

        if (empty($erreurs)) {
            $this->fournisseur->ajouter($donnees);

            $_SESSION['message_succes'] = 'Le fournisseur a été ajouté avec succès !';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: index.php?page=fournisseurs');
            exit;
        }
    }

    ob_start();

    require __DIR__ . '/../vues/fournisseurs/creer.php';

    $contenu = ob_get_clean();

    require __DIR__ . '/../vues/layouts/main.php';
}


public function modifier()
{
    $titre = 'Modifier un fournisseur';
    $erreurs = [];

    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        header('Location: index.php?page=fournisseurs');
        exit;
    }

    $fournisseur = $this->fournisseur->obtenirParId($id);

    if (!$fournisseur) {
        header('Location: index.php?page=fournisseurs');
        exit;
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrf_token'];

    $donnees = [
        'raison_sociale' => $fournisseur['raison_sociale'],
        'siret' => $fournisseur['siret'],
        'email_fournisseur' => $fournisseur['email_fournisseur'],
        'telephone_fournisseur' => $fournisseur['telephone_fournisseur'],
        'adresse_fournisseur' => $fournisseur['adresse_fournisseur'],
        'code_postal_fournisseur' => $fournisseur['code_postal_fournisseur'],
        'ville_fournisseur' => $fournisseur['ville_fournisseur']
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (
            !isset($_POST['csrf_token'])
            || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            die('Erreur : jeton de sécurité invalide.');
        }

        foreach ($donnees as $champ => $valeur) {
            $donnees[$champ] = trim($_POST[$champ] ?? '');
        }

        if ($donnees['raison_sociale'] === '') {
            $erreurs[] = 'La raison sociale est obligatoire.';
        }

        if (
            $donnees['siret'] !== ''
            && !preg_match('/^[0-9]{14}$/', $donnees['siret'])
        ) {
            $erreurs[] = 'Le SIRET doit contenir 14 chiffres.';
        }

        if (
            $donnees['email_fournisseur'] !== ''
            && !filter_var($donnees['email_fournisseur'], FILTER_VALIDATE_EMAIL)
        ) {
            $erreurs[] = 'L’adresse email est invalide.';
        }

        if (
            $donnees['code_postal_fournisseur'] !== ''
            && !preg_match('/^[0-9]{5}$/', $donnees['code_postal_fournisseur'])
        ) {
            $erreurs[] = 'Le code postal doit contenir 5 chiffres.';
        }

        if (empty($erreurs)) {
            $this->fournisseur->modifier($id, $donnees);

            $_SESSION['message_succes'] = 'Le fournisseur a été modifié avec succès !';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: index.php?page=fournisseurs');
            exit;
        }
    }

    ob_start();

    require __DIR__ . '/../vues/fournisseurs/modifier.php';

    $contenu = ob_get_clean();

    require __DIR__ . '/../vues/layouts/main.php';
}


}
