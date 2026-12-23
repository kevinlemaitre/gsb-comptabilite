
<?php

class FactureFournisseurControlleur
{
    private FactureFournisseur $factureFournisseur;

    public function __construct(PDO $pdo)
    {
        $this->factureFournisseur = new FactureFournisseur($pdo);
    }

    /**
     * Affiche une vue avec les données nécessaires.
     */
    private function afficher(string $vue, array $donnees = []): void
    {
        extract($donnees);

        ob_start();

        require __DIR__ . '/../vues/' . $vue . '.php';

        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }

    /**
     * Redirige vers une autre page.
     */
    private function rediriger(string $page): void
    {
        header('Location: index.php?page=' . $page);
        exit;
    }

    /**
     * Vérifie le jeton CSRF.
     */
    private function verifierCSRF(): void
    {
        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST'
            || empty($_SESSION['csrf_token'])
            || empty($_POST['csrf_token'])
            || !hash_equals(
                $_SESSION['csrf_token'],
                $_POST['csrf_token']
            )
        ) {
            http_response_code(403);
            exit('Requête invalide.');
        }
    }

    /**
     * Génère un nouveau jeton CSRF.
     */
    private function nouveauToken(): void
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    /**
     * Nettoie les données du formulaire.
     */
    private function nettoyerDonnees(): array
    {
        return [
            'numero' => trim($_POST['numero'] ?? ''),
            'date_emission' => trim($_POST['date_emission'] ?? ''),
            'date_echeance' => trim($_POST['date_echeance'] ?? ''),
            'montant_ht' => str_replace(
                ',',
                '.',
                trim($_POST['montant_ht'] ?? '')
            ),
            'id_fournisseur' => filter_var(
                $_POST['id_fournisseur'] ?? null,
                FILTER_VALIDATE_INT
            )
        ];
    }

    /**
     * Valide les données du formulaire.
     */
    private function validerDonnees(array $donnees): ?string
    {
        if (
            $donnees['numero'] === ''
            || strlen($donnees['numero']) > 50
        ) {
            return "Le numéro de facture est obligatoire (50 caractères maximum).";
        }

        if (
            $donnees['id_fournisseur'] === false
            || $donnees['id_fournisseur'] === null
            || $donnees['id_fournisseur'] <= 0
        ) {
            return "Veuillez sélectionner un fournisseur valide.";
        }

        $dateEmission = DateTime::createFromFormat(
            '!Y-m-d',
            $donnees['date_emission']
        );

        $dateEcheance = DateTime::createFromFormat(
            '!Y-m-d',
            $donnees['date_echeance']
        );

        if (
            !$dateEmission
            || $dateEmission->format('Y-m-d') !== $donnees['date_emission']
        ) {
            return "La date d'émission est invalide.";
        }

        if (
            !$dateEcheance
            || $dateEcheance->format('Y-m-d') !== $donnees['date_echeance']
        ) {
            return "La date d'échéance est invalide.";
        }

        try {
            $montantHTCentimes = Montant::versCentimes(
                (string) $donnees['montant_ht'],
                false
            );
        } catch (InvalidArgumentException $exception) {
            return "Le montant HT doit comporter au maximum deux décimales.";
        }

        if (
            $montantHTCentimes <= 0
            || $montantHTCentimes > Montant::MONTANT_MAX_CENTIMES
        ) {
            return "Le montant HT doit être positif et comporter au maximum deux décimales.";
        }

        if ($donnees['date_echeance'] < $donnees['date_emission']) {
            return "La date d'échéance doit être postérieure ou égale à la date d'émission.";
        }

        return null;
    }

    /**
     * Enregistre un message temporaire.
     */
    private function message(string $type, string $texte): void
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'texte' => $texte
        ];
    }

    /**
     * Liste les factures fournisseurs.
     */
    public function index(): void
    {
        $recherche = trim($_GET['recherche'] ?? '');
        $statut = trim($_GET['statut'] ?? '');

        $factures = $this->factureFournisseur->obtenirToutes(
            $recherche !== '' ? $recherche : null,
            $statut !== '' ? $statut : null
        );

        $this->afficher(
            'factures_fournisseurs/index',
            [
                'factures' => $factures,
                'recherche' => $recherche,
                'statut' => $statut
            ]
        );
    }

    /**
     * Crée une facture fournisseur.
     */
    public function creer(): void
    {
        $donnees = [
            'numero' => '',
            'date_emission' => date('Y-m-d'),
            'date_echeance' => '',
            'montant_ht' => '',
            'id_fournisseur' => ''
        ];

        $erreur = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCSRF();

            $donnees = $this->nettoyerDonnees();

            $erreur = $this->validerDonnees($donnees);

            if ($erreur === null) {
                try {
                    $idUtilisateur = (int) (
                        $_SESSION['utilisateur']['id_utilisateur'] ?? 0
                    );

                    $id = $this->factureFournisseur->ajouter(
                        $donnees,
                        $idUtilisateur
                    );

                    $this->nouveauToken();

                    $this->message(
                        'succes',
                        'La facture fournisseur a été créée avec succès.'
                    );

                    $this->rediriger(
                        'details_facture_fournisseur&id=' . $id
                    );

                } catch (Throwable $e) {
                    $erreur = $e->getMessage();
                }
            }
        }

        $fournisseurs = $this->factureFournisseur
            ->obtenirFournisseursActifs();

        $this->afficher(
            'factures_fournisseurs/creer',
            [
                'fournisseurs' => $fournisseurs,
                'donnees' => $donnees,
                'erreur' => $erreur,
                'tauxTVA' => 20
            ]
        );
    }

    /**
     * Modifie une facture fournisseur en brouillon.
     */
    public function modifier(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            $this->rediriger('factures_fournisseurs');
        }

        $facture = $this->factureFournisseur->obtenirParId($id);

        if (!$facture) {
            $this->rediriger('factures_fournisseurs');
        }

        if ($facture['statut_fournisseur'] !== 'BROUILLON' || $facture['statut_ecriture'] !== 'BROUILLON') {
            $this->message(
                'erreur',
                'Seules les factures en brouillon peuvent être modifiées.'
            );

            $this->rediriger(
                'details_facture_fournisseur&id=' . $id
            );
        }

        $donnees = [
            'numero' => $facture['numero_facture_fournisseur'],
            'date_emission' => $facture['date_emission_fournisseur'],
            'date_echeance' => $facture['date_echeance_fournisseur'],
            'montant_ht' => $facture['montant_ht_fournisseur'],
            'id_fournisseur' => $facture['id_fournisseur']
        ];

        $erreur = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCSRF();

            $donnees = $this->nettoyerDonnees();

            $erreur = $this->validerDonnees($donnees);

            if ($erreur === null) {
                try {
                    $this->factureFournisseur->modifier(
                        $id,
                        $donnees
                    );

                    $this->nouveauToken();

                    $this->message(
                        'succes',
                        'La facture fournisseur a été modifiée avec succès.'
                    );

                    $this->rediriger(
                        'details_facture_fournisseur&id=' . $id
                    );

                } catch (Throwable $e) {
                    $erreur = $e->getMessage();
                }
            }
        }

        $fournisseurs = $this->factureFournisseur
            ->obtenirFournisseursActifs();

        $this->afficher(
            'factures_fournisseurs/modifier',
            [
                'facture' => $facture,
                'fournisseurs' => $fournisseurs,
                'donnees' => $donnees,
                'erreur' => $erreur,
                'tauxTVA' => 20
            ]
        );
    }

    /**
     * Affiche les détails d'une facture fournisseur.
     */
    public function details(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            $this->rediriger('factures_fournisseurs');
        }

        $facture = $this->factureFournisseur->obtenirParId($id);

        if (!$facture) {
            $this->rediriger('factures_fournisseurs');
        }

        $lignes = $this->factureFournisseur
            ->obtenirLignesComptables($id);

        $this->afficher(
            'factures_fournisseurs/details',
            [
                'facture' => $facture,
                'lignes' => $lignes
            ]
        );
    }
}
