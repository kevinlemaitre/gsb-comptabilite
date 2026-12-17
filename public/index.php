<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controlleurs/AccueilControlleur.php';

// Récupération de la page demandée
$page = $_GET['page'] ?? 'accueil';

// Définition des routes autorisées
$routes = [
    'accueil' => [
        'controller' => AccueilControlleur::class,
        'method' => 'index'
    ]
];

// Vérification de l'existence de la route
if (isset($routes[$page])) {

    $controllerName = $routes[$page]['controller'];
    $method = $routes[$page]['method'];

    $controller = new $controllerName();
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

