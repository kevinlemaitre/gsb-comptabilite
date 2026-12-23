
<?php

require_once __DIR__ . '/../modeles/Utilisateur.php';
require_once __DIR__ . '/../modeles/HistoriqueAudit.php';

class UtilisateurControlleur
{
    private PDO $pdo;
    private Utilisateur $utilisateur;
    private HistoriqueAudit $audit;

    private const ROLES = [
        'Administrateur',
        'Comptable',
        'Responsable financier'
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->utilisateur = new Utilisateur($pdo);
        $this->audit = new HistoriqueAudit($pdo);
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

        require __DIR__ . '/../vues/utilisateurs/' . $vue . '.php';

        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }

    private function rediriger(): void
    {
        header('Location: index.php?page=utilisateurs');
        exit;
    }

    private function validerDonnees(array $donnees, ?int $id = null): array
    {
        $erreurs = [];

        foreach ([
            'nom_utilisateur' => 'Le nom',
            'prenom_utilisateur' => 'Le prénom',
            'email_utilisateur' => 'L’adresse e-mail'
        ] as $champ => $libelle) {
            if (trim($donnees[$champ] ?? '') === '') {
                $erreurs[] = $libelle . ' est obligatoire.';
            }
        }

        if (
            !empty($donnees['email_utilisateur'])
            && !filter_var($donnees['email_utilisateur'], FILTER_VALIDATE_EMAIL)
        ) {
            $erreurs[] = 'L’adresse e-mail est invalide.';
        }

        if (strlen($donnees['nom_utilisateur'] ?? '') > 100) {
            $erreurs[] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if (strlen($donnees['prenom_utilisateur'] ?? '') > 100) {
            $erreurs[] = 'Le prénom ne doit pas dépasser 100 caractères.';
        }

        if (strlen($donnees['email_utilisateur'] ?? '') > 255) {
            $erreurs[] = 'L’adresse e-mail ne doit pas dépasser 255 caractères.';
        }

        if (!in_array($donnees['role'] ?? '', self::ROLES, true)) {
            $erreurs[] = 'Le rôle sélectionné est invalide.';
        }

        if (
            !empty($donnees['email_utilisateur'])
            && $this->utilisateur->emailExiste(
                $donnees['email_utilisateur'],
                $id
            )
        ) {
            $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
        }

        return $erreurs;
    }

    public function index(): void
    {
        $recherche = trim($_GET['recherche'] ?? '');

        $utilisateurs = $this->utilisateur->obtenirTous($recherche);

        $titre = 'Gestion des utilisateurs';

        $this->afficher('index', compact(
            'titre',
            'utilisateurs',
            'recherche'
        ));
    }

    public function creer(): void
    {
        $titre = 'Créer un utilisateur';
        $erreurs = [];

        $donnees = [
            'nom_utilisateur' => '',
            'prenom_utilisateur' => '',
            'email_utilisateur' => '',
            'role' => ''
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCSRF();

            foreach ($donnees as $champ => $valeur) {
                $donnees[$champ] = trim($_POST[$champ] ?? '');
            }

            $erreurs = $this->validerDonnees($donnees);

            $motDePasse = $_POST['mot_de_passe'] ?? '';
            $confirmation = $_POST['confirmation_mot_de_passe'] ?? '';

            if (strlen($motDePasse) < 12) {
                $erreurs[] = 'Le mot de passe doit contenir au moins 12 caractères.';
            }

            if ($motDePasse !== $confirmation) {
                $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
            }

            if (empty($erreurs)) {
                $donnees['mot_de_passe'] = password_hash(
                    $motDePasse,
                    PASSWORD_DEFAULT
                );

                $this->utilisateur->ajouter($donnees);

                $_SESSION['message'] = [
                    'type' => 'success',
                    'texte' => 'Utilisateur créé avec succès.'
                ];

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $this->rediriger();
            }
        }

        $roles = self::ROLES;

        $this->afficher('creer', compact(
            'titre',
            'erreurs',
            'donnees',
            'roles'
        ));
    }

    public function modifier(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            $this->rediriger();
        }

        $utilisateur = $this->utilisateur->obtenirParId($id);

        if (!$utilisateur) {
            $_SESSION['message'] = [
                'type' => 'error',
                'texte' => 'Utilisateur introuvable.'
            ];

            $this->rediriger();
        }

        $titre = 'Modifier un utilisateur';
        $erreurs = [];
        $donnees = $utilisateur;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCSRF();

            foreach ([
                'nom_utilisateur',
                'prenom_utilisateur',
                'email_utilisateur',
                'role'
            ] as $champ) {
                $donnees[$champ] = trim($_POST[$champ] ?? '');
            }

            $erreurs = $this->validerDonnees($donnees, $id);

            $nouveauMotDePasse = $_POST['mot_de_passe'] ?? '';
            $confirmation = $_POST['confirmation_mot_de_passe'] ?? '';

            if ($nouveauMotDePasse !== '') {
                if (strlen($nouveauMotDePasse) < 12) {
                    $erreurs[] = 'Le nouveau mot de passe doit contenir au moins 12 caractères.';
                }

                if ($nouveauMotDePasse !== $confirmation) {
                    $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
                }
            }

            if (empty($erreurs)) {
                $this->pdo->beginTransaction();

                try {
                    if (
                        $utilisateur['role'] === 'Administrateur'
                        && (bool) $utilisateur['actif_utilisateur']
                        && $donnees['role'] !== 'Administrateur'
                        && $this->utilisateur->verrouillerAdministrateursActifs() <= 1
                    ) {
                        $erreurs[] = 'Impossible de retirer le rôle au dernier administrateur actif.';
                    }

                    if (empty($erreurs)) {
                        if (!$this->utilisateur->modifier($id, $donnees)) {
                            throw new RuntimeException('La modification de l’utilisateur a échoué.');
                        }

                        if ($nouveauMotDePasse !== '') {
                            $hash = password_hash(
                                $nouveauMotDePasse,
                                PASSWORD_DEFAULT
                            );

                            if (!$this->utilisateur->changerMotDePasse($id, $hash)) {
                                throw new RuntimeException('Le changement du mot de passe a échoué.');
                            }
                        }

                        if (
                            $donnees['role'] !== $utilisateur['role']
                            || $nouveauMotDePasse !== ''
                        ) {
                            if (!$this->audit->enregistrer(
                                'MODIFICATION',
                                'Modification du rôle ou du mot de passe utilisateur',
                                'UTILISATEUR',
                                $id,
                                [
                                    'role' => $utilisateur['role'],
                                    'mot_de_passe_modifie' => false
                                ],
                                [
                                    'role' => $donnees['role'],
                                    'mot_de_passe_modifie' => $nouveauMotDePasse !== ''
                                ]
                            )) {
                                throw new RuntimeException(
                                    'La trace de sécurité de l’utilisateur n’a pas pu être enregistrée.'
                                );
                            }
                        }

                        $this->pdo->commit();
                    } else {
                        $this->pdo->rollBack();
                    }
                } catch (Throwable $e) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }

                    throw $e;
                }

                if (empty($erreurs)) {
                    $sessionUtilisateurId = (int) (
                        $_SESSION['utilisateur']['id_utilisateur'] ?? 0
                    );
                    $identifiantsModifies = $id === $sessionUtilisateurId
                        && (
                            $donnees['role'] !== $utilisateur['role']
                            || $nouveauMotDePasse !== ''
                        );

                    if ($identifiantsModifies) {
                        $_SESSION = [];
                        session_regenerate_id(true);
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        header('Location: index.php?page=connexion');
                        exit;
                    }

                    $_SESSION['message'] = [
                        'type' => 'success',
                        'texte' => 'Utilisateur modifié avec succès.'
                    ];

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    $this->rediriger();
                }
            }
        }

        $roles = self::ROLES;

        $this->afficher('modifier', compact(
            'titre',
            'erreurs',
            'donnees',
            'roles',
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

        if (!$id) {
            $this->rediriger();
        }

        if ((int) $_SESSION['utilisateur']['id_utilisateur'] === $id) {
            $_SESSION['message'] = [
                'type' => 'error',
                'texte' => 'Vous ne pouvez pas désactiver votre propre compte.'
            ];

            $this->rediriger();
        }

        $utilisateur = $this->utilisateur->obtenirParId($id);

        if (!$utilisateur) {
            $this->rediriger();
        }

        $nouvelEtat = !(bool) $utilisateur['actif_utilisateur'];

        $this->pdo->beginTransaction();

        try {
            if (
                !$nouvelEtat
                && $utilisateur['role'] === 'Administrateur'
                && $this->utilisateur->verrouillerAdministrateursActifs() <= 1
            ) {
                $this->pdo->rollBack();

                $_SESSION['message'] = [
                    'type' => 'error',
                    'texte' => 'Impossible de désactiver le dernier administrateur actif.'
                ];

                $this->rediriger();
            }

            if (!$this->utilisateur->changerStatut($id, $nouvelEtat)) {
                throw new RuntimeException('Le changement de statut a échoué.');
            }

            if (!$this->audit->enregistrer(
                'CHANGEMENT_STATUT',
                'Changement du statut utilisateur',
                'UTILISATEUR',
                $id,
                ['actif_utilisateur' => (bool) $utilisateur['actif_utilisateur']],
                ['actif_utilisateur' => $nouvelEtat]
            )) {
                throw new RuntimeException(
                    'La trace de sécurité de l’utilisateur n’a pas pu être enregistrée.'
                );
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }

        $_SESSION['message'] = [
            'type' => 'success',
            'texte' => $nouvelEtat
                ? 'Utilisateur réactivé.'
                : 'Utilisateur désactivé.'
        ];

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $this->rediriger();
    }
}
