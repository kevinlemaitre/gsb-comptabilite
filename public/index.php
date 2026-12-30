
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
if (
    isset($_SERVER['HTTP_HOST'])
    && str_starts_with($_SERVER['HTTP_HOST'], 'localhost')
) {
    $baseUrl = '/gsb-comptabilite/public';
} else {
    $baseUrl = '/gsb-comptabilite';
}

define('BASE_URL', $baseUrl);

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../app/controlleurs/AccueilControlleur.php';
require_once __DIR__ . '/../app/controlleurs/ClientControlleur.php';
require_once __DIR__ . '/../app/controlleurs/FournisseurControlleur.php';
require_once __DIR__ . '/../app/controlleurs/CompteComptableControlleur.php';
require_once __DIR__ . '/../app/controlleurs/JournalComptableControlleur.php';
require_once __DIR__ . '/../app/controlleurs/ExerciceComptableControlleur.php';
require_once __DIR__ . '/../app/controlleurs/UtilisateurControlleur.php';
require_once __DIR__ . '/../app/controlleurs/AuthentificationControlleur.php';
require_once __DIR__ . '/../app/controlleurs/FactureClientControlleur.php';
require_once __DIR__ . '/../app/controlleurs/FactureFournisseurControlleur.php';
require_once __DIR__ . '/../app/controlleurs/PaiementClientControlleur.php';
require_once __DIR__ . '/../app/controlleurs/PaiementFournisseurControlleur.php';
require_once __DIR__ . '/../app/controlleurs/EcritureComptableControlleur.php';
require_once __DIR__ . '/../app/controlleurs/ConsultationJournalControlleur.php';
require_once __DIR__ . '/../app/controlleurs/GrandLivreControlleur.php';
require_once __DIR__ . '/../app/controlleurs/BalanceComptableControlleur.php';
require_once __DIR__ . '/../app/controlleurs/TableauBordControlleur.php';
require_once __DIR__ . '/../app/controlleurs/ExportPdfControlleur.php';
require_once __DIR__ . '/../app/controlleurs/AuditControlleur.php';

require_once __DIR__ . '/../app/modeles/FactureClient.php';
require_once __DIR__ . '/../app/modeles/FactureFournisseur.php';


// Récupération de la page demandée
$page = $_GET['page'] ?? 'accueil';

foreach ($_GET as $valeur) {
    if (!is_string($valeur)) {
        http_response_code(400);
        exit('Paramètre de requête invalide.');
    }
}

if (!is_string($page)) {
    http_response_code(400);
    exit('Route invalide.');
}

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


    'connexion' => [
    'controller' => AuthentificationControlleur::class,
    'method' => 'connexion',
    'with_pdo' => true
    ],

    'deconnexion' => [
    'controller' => AuthentificationControlleur::class,
    'method' => 'deconnexion',
    'with_pdo' => true
    ],


    'utilisateurs' => [
    'controller' => UtilisateurControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'creer_utilisateur' => [
    'controller' => UtilisateurControlleur::class,
    'method' => 'creer',
    'with_pdo' => true
    ],

    'modifier_utilisateur' => [
    'controller' => UtilisateurControlleur::class,
    'method' => 'modifier',
    'with_pdo' => true
    ],

    'changer_statut_utilisateur' => [
    'controller' => UtilisateurControlleur::class,
    'method' => 'changerStatut',
    'with_pdo' => true
    ],

    'factures_clients' => [
    'controller' => FactureClientControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'creer_facture_client' => [
    'controller' => FactureClientControlleur::class,
    'method' => 'creer',
    'with_pdo' => true
    ],

    'modifier_facture_client' => [
    'controller' => FactureClientControlleur::class,
    'method' => 'modifier',
    'with_pdo' => true
    ],

    'details_facture_client' => [
    'controller' => FactureClientControlleur::class,
    'method' => 'details',
    'with_pdo' => true
    ],

    'factures_fournisseurs' => [
    'controller' => FactureFournisseurControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'creer_facture_fournisseur' => [
    'controller' => FactureFournisseurControlleur::class,
    'method' => 'creer',
    'with_pdo' => true
    ],

    'modifier_facture_fournisseur' => [
    'controller' => FactureFournisseurControlleur::class,
    'method' => 'modifier',
    'with_pdo' => true
    ],

    'details_facture_fournisseur' => [
    'controller' => FactureFournisseurControlleur::class,
    'method' => 'details',
    'with_pdo' => true
    ],

    'paiements_clients' => [
        'controller' => PaiementClientControlleur::class,
        'method' => 'index',
        'with_pdo' => true
    ],

    'creer_paiement_client' => [
        'controller' => PaiementClientControlleur::class,
        'method' => 'creer',
        'with_pdo' => true
    ],

    'historique_paiements_client' => [
        'controller' => PaiementClientControlleur::class,
        'method' => 'historique',
        'with_pdo' => true
    ],

    'paiements_fournisseurs' => [
    'controller' => PaiementFournisseurControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'creer_paiement_fournisseur' => [
    'controller' => PaiementFournisseurControlleur::class,
    'method' => 'creer',
    'with_pdo' => true
    ],

    'historique_paiements_fournisseur' => [
    'controller' => PaiementFournisseurControlleur::class,
    'method' => 'historique',
    'with_pdo' => true
    ],

    'ecritures' => [
    'controller' => EcritureComptableControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'details_ecriture' => [
    'controller' => EcritureComptableControlleur::class,
    'method' => 'details',
    'with_pdo' => true
    ],

    'valider_ecriture' => [
    'controller' => EcritureComptableControlleur::class,
    'method' => 'valider',
    'with_pdo' => true
    ],

    'contrepasser_ecriture' => [
    'controller' => EcritureComptableControlleur::class,
    'method' => 'contrepasser',
    'with_pdo' => true
    ],

    'journal_comptable' => [
    'controller' => ConsultationJournalControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'grand_livre' => [
    'controller' => GrandLivreControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'balance' => [
    'controller' => BalanceComptableControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'tableau_bord' => [
    'controller' => TableauBordControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ],

    'export_facture_client_pdf' => [
    'controller' => ExportPdfControlleur::class,
    'method' => 'factureClient',
    'with_pdo' => true
    ],

    'export_facture_fournisseur_pdf' => [
    'controller' => ExportPdfControlleur::class,
    'method' => 'factureFournisseur',
    'with_pdo' => true
    ],

    'export_journal_pdf' => [
    'controller' => ExportPdfControlleur::class,
    'method' => 'journalComptable',
    'with_pdo' => true
    ],

    'export_grand_livre_pdf' => [
    'controller' => ExportPdfControlleur::class,
    'method' => 'grandLivre',
    'with_pdo' => true
    ],

    'export_balance_pdf' => [
    'controller' => ExportPdfControlleur::class,
    'method' => 'balanceGenerale',
    'with_pdo' => true
    ],

    'audit' => [
    'controller' => AuditControlleur::class,
    'method' => 'index',
    'with_pdo' => true
    ]
];


$rolesTous = ['Administrateur', 'Comptable', 'Responsable financier'];
$rolesComptabilite = ['Administrateur', 'Comptable'];
$rolesConsultation = ['Administrateur', 'Comptable', 'Responsable financier'];
$rolesFinance = ['Administrateur', 'Responsable financier'];
$rolesAdministrateur = ['Administrateur'];

$pagesPubliques = ['connexion'];

$rolesAutorises = [
    'accueil' => $rolesTous,
    'clients' => $rolesTous,
    'creer_client' => $rolesTous,
    'modifier_client' => $rolesTous,
    'activer_client' => $rolesTous,
    'desactiver_client' => $rolesTous,
    'fournisseurs' => $rolesTous,
    'creer_fournisseur' => $rolesTous,
    'modifier_fournisseur' => $rolesTous,
    'comptes' => $rolesAdministrateur,
    'creer_compte' => $rolesAdministrateur,
    'modifier_compte' => $rolesAdministrateur,
    'changer_statut_compte' => $rolesAdministrateur,
    'journaux' => $rolesFinance,
    'creer_journal' => $rolesAdministrateur,
    'modifier_journal' => $rolesAdministrateur,
    'changer_statut_journal' => $rolesAdministrateur,
    'exercices' => $rolesFinance,
    'creer_exercice' => $rolesAdministrateur,
    'modifier_exercice' => $rolesAdministrateur,
    'changer_statut_exercice' => $rolesAdministrateur,
    'cloturer_exercice' => $rolesAdministrateur,
    'deconnexion' => $rolesTous,
    'utilisateurs' => $rolesAdministrateur,
    'creer_utilisateur' => $rolesAdministrateur,
    'modifier_utilisateur' => $rolesAdministrateur,
    'changer_statut_utilisateur' => $rolesAdministrateur,
    'factures_clients' => $rolesComptabilite,
    'creer_facture_client' => $rolesComptabilite,
    'modifier_facture_client' => $rolesComptabilite,
    'details_facture_client' => $rolesConsultation,
    'factures_fournisseurs' => $rolesComptabilite,
    'creer_facture_fournisseur' => $rolesComptabilite,
    'modifier_facture_fournisseur' => $rolesComptabilite,
    'details_facture_fournisseur' => $rolesConsultation,
    'paiements_clients' => $rolesConsultation,
    'creer_paiement_client' => $rolesComptabilite,
    'historique_paiements_client' => $rolesConsultation,
    'paiements_fournisseurs' => $rolesConsultation,
    'creer_paiement_fournisseur' => $rolesComptabilite,
    'historique_paiements_fournisseur' => $rolesConsultation,
    'ecritures' => $rolesConsultation,
    'details_ecriture' => $rolesConsultation,
    'valider_ecriture' => $rolesComptabilite,
    'contrepasser_ecriture' => $rolesComptabilite,
    'journal_comptable' => $rolesConsultation,
    'grand_livre' => $rolesConsultation,
    'balance' => $rolesConsultation,
    'tableau_bord' => $rolesConsultation,
    'export_facture_client_pdf' => $rolesComptabilite,
    'export_facture_fournisseur_pdf' => $rolesComptabilite,
    'export_journal_pdf' => $rolesComptabilite,
    'export_grand_livre_pdf' => $rolesComptabilite,
    'export_balance_pdf' => $rolesConsultation,
    'audit' => $rolesAdministrateur
];

$routesSansAutorisation = array_diff(
    array_keys($routes),
    array_merge($pagesPubliques, array_keys($rolesAutorises))
);

if ($routesSansAutorisation !== []) {
    throw new LogicException(
        'Des routes n’ont pas de permission explicite : '
        . implode(', ', $routesSansAutorisation)
    );
}

if (isset($_SESSION['utilisateur'])) {
    require_once __DIR__ . '/../app/modeles/Authentification.php';

    $authentification = new Authentification($pdo);
    $utilisateurSessionValide = is_array($_SESSION['utilisateur'])
        && $authentification->sessionValide($_SESSION['utilisateur']);

    if (!$utilisateurSessionValide) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        header('Location: index.php?page=connexion');
        exit;
    }
}

if (!in_array($page, $pagesPubliques, true)) {
    if (empty($_SESSION['utilisateur'])) {
        header('Location: index.php?page=connexion');
        exit;
    }
}

if (isset($rolesAutorises[$page])) {
    $role = $_SESSION['utilisateur']['role'] ?? '';

    if (!in_array($role, $rolesAutorises[$page], true)) {
        http_response_code(403);
        exit('Accès interdit : vous ne possédez pas les droits nécessaires.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $valeur) {
        if (!is_string($valeur)) {
            http_response_code(400);
            exit('Données de formulaire invalides.');
        }
    }

    $jetonCSRF = $_POST['csrf_token'] ?? null;

    if (
        !is_string($jetonCSRF)
        || !isset($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $jetonCSRF)
    ) {
        http_response_code(403);
        exit('Jeton de sécurité invalide.');
    }
}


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


