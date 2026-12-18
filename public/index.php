
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../app/controlleurs/AccueilControlleur.php';
require_once __DIR__ . '/../app/controlleurs/ClientControlleur.php';
require_once __DIR__ . '/../app/controlleurs/FournisseurControlleur.php';
require_once __DIR__ . '/../app/controlleurs/CompteComptableControlleur.php';
require_once __DIR__ . '/../app/controlleurs/JournalComptableControlleur.php';
require_once __DIR__ . '/../app/controlleurs/ExerciceComptableControlleur.php';

// Récupération de la page demandée
$page = $_GET['page'] ?? 'accueil';

// Définition des routes autorisées
$routes = [
    'accueil' => [
        'controller' => AccueilControlleur::class,
        'method' => 'index'
    ],

    'clients' => [
        'controller' => ClientControlleur::class,
        'method' => 'index',
        'with_pdo' => true
    ],

    'creer_client' => [
        'controller' => ClientControlleur::class,
        'method' => 'creer',
        'with_pdo' => true
    ],

    'modifier_client' => [
    'controller' => ClientControlleur::class,
    'method' => 'modifier',
    'with_pdo' => true
    ],

    'activer_client' => [
    'controller' => ClientControlleur::class,
    'method' => 'activer',
    'with_pdo' => true
    ],

    'desactiver_client' => [
    'controller' => ClientControlleur::class,
    'method' => 'desactiver',
    'with_pdo' => true
    ],

    'fournisseurs' => [
    'controller' => FournisseurControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'creer_fournisseur' => [
    'controller' => FournisseurControlleur::class,
    'method' => 'creer',
    'with_pdo' => true
    ],

    'modifier_fournisseur' => [
    'controller' => FournisseurControlleur::class,
    'method' => 'modifier',
    'with_pdo' => true
    ],

    'comptes' => [
    'controller' => CompteComptableControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'creer_compte' => [
    'controller' => CompteComptableControlleur::class,
    'method' => 'creer',
    'with_pdo' => true
    ],

    'modifier_compte' => [
    'controller' => CompteComptableControlleur::class,
    'method' => 'modifier',
    'with_pdo' => true
    ],

    'changer_statut_compte' => [
    'controller' => CompteComptableControlleur::class,
    'method' => 'changerStatut',
    'with_pdo' => true
    ],

    'journaux' => [
    'controller' => JournalComptableControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'creer_journal' => [
    'controller' => JournalComptableControlleur::class,
    'method' => 'creer',
    'with_pdo' => true
    ],

    'modifier_journal' => [
    'controller' => JournalComptableControlleur::class,
    'method' => 'modifier',
    'with_pdo' => true
    ],

    'changer_statut_journal' => [
    'controller' => JournalComptableControlleur::class,
    'method' => 'changerStatut',
    'with_pdo' => true
    ],


    'exercices' => [
    'controller' => ExerciceComptableControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'creer_exercice' => [
    'controller' => ExerciceComptableControlleur::class,
    'method' => 'creer',
    'with_pdo' => true
    ],

    'modifier_exercice' => [
    'controller' => ExerciceComptableControlleur::class,
    'method' => 'modifier',
    'with_pdo' => true
    ],

    'changer_statut_exercice' => [
    'controller' => ExerciceComptableControlleur::class,
    'method' => 'changerStatut',
    'with_pdo' => true
    ],

    'cloturer_exercice' => [
    'controller' => ExerciceComptableControlleur::class,
    'method' => 'cloturer',
    'with_pdo' => true
    ],

];

// Vérification de l'existence de la route
if (isset($routes[$page])) {

    $controllerName = $routes[$page]['controller'];
    $method = $routes[$page]['method'];

    // Certains contrôleurs ont besoin de la connexion à la BDD
    if (!empty($routes[$page]['with_pdo'])) {
        $controller = new $controllerName($pdo);
    } else {
        $controller = new $controllerName();
    }

    $controller->$method();

} else {

    http_response_code(404);

    $titre = 'Page introuvable';

    ob_start();
    ?>
    <h2>Erreur 404</h2>
    <p>La page demandée n'existe pas.</p>
    <a href="index.php?page=accueil">Retour à l'accueil</a>
    <?php

    $contenu = ob_get_clean();

    require_once __DIR__ . '/../app/vues/layouts/main.php';
}


