
<?php

require_once __DIR__ . '/../modeles/PaiementFournisseur.php';

class PaiementFournisseurControlleur
{
    private PaiementFournisseur $paiementFournisseur;

    public function __construct(PDO $pdo)
    {
        $this->paiementFournisseur = new PaiementFournisseur($pdo);
    }

    private function afficher(string $vue, array $donnees = []): void
    {
        extract($donnees);

        ob_start();
        require __DIR__ . '/../vues/' . $vue . '.php';
        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }

    private function rediriger(string $page): void
    {
        header('Location: index.php?page=' . $page);
        exit;
    }

    private function verifierCSRF(): void
    {
        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isset($_POST['csrf_token'], $_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            http_response_code(403);
            exit('Requête invalide.');
        }
    }

    private function nouveauToken(): void
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    private function message(string $type, string $texte): void
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $texte
        ];
    }

    /**
     * Nettoie les données du formulaire.
     */
    private function nettoyerDonnees(): array
    {
        return [
            'id_facture_fournisseur' => filter_var(
                $_POST['id_facture_fournisseur'] ?? null,
                FILTER_VALIDATE_INT
            ),
            'date_paiement' => trim($_POST['date_paiement'] ?? ''),
            'montant' => str_replace(
                ',',
                '.',
                trim($_POST['montant'] ?? '')
            ),
            'mode_paiement' => trim($_POST['mode_paiement'] ?? ''),
            'reference_paiement' => trim(
                $_POST['reference_paiement'] ?? ''
            )
        ];
    }

    /**
     * Vérifie les données du formulaire.
     */
    private function validerDonnees(array $donnees): ?string
    {
        if (
            $donnees['id_facture_fournisseur'] === false
            || $donnees['id_facture_fournisseur'] === null
            || $donnees['id_facture_fournisseur'] <= 0
        ) {
            return "Veuillez sélectionner une facture fournisseur valide.";
        }

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $donnees['date_paiement']
        );

        if (
            !$date
            || $date->format('Y-m-d') !== $donnees['date_paiement']
        ) {
            return "La date du paiement est invalide.";
        }

        try {
            $montantCentimes = Montant::versCentimes(
                (string) $donnees['montant'],
                false
            );
        } catch (InvalidArgumentException $exception) {
            return "Le montant doit comporter au maximum deux décimales.";
        }

        if (
            $montantCentimes <= 0
            || $montantCentimes > Montant::MONTANT_MAX_CENTIMES
        ) {
            return "Le montant doit être supérieur à zéro et valide.";
        }

        if (
            $donnees['mode_paiement'] === ''
            || strlen($donnees['mode_paiement']) > 50
        ) {
            return "Veuillez renseigner un mode de paiement valide.";
        }

        if (strlen($donnees['reference_paiement']) > 100) {
            return "La référence ne doit pas dépasser 100 caractères.";
        }

        return null;
    }

    /**
     * Affiche les factures fournisseurs réglables.
     */
    public function index(): void
    {
        $factures = $this->paiementFournisseur
            ->obtenirFacturesReglables();

        $this->afficher('paiements_fournisseurs/index', [
            'factures' => $factures
        ]);
    }

    /**
     * Enregistre un paiement fournisseur.
     */
    public function creer(): void
    {
        $erreur = null;
        $donnees = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCSRF();

            $donnees = $this->nettoyerDonnees();
            $erreur = $this->validerDonnees($donnees);

            if ($erreur === null) {
                try {
                    $idUtilisateur = (int) (
                        $_SESSION['utilisateur']['id_utilisateur'] ?? 0
                    );

                    $id = $this->paiementFournisseur->ajouter(
                        $donnees,
                        $idUtilisateur
                    );

                    $this->nouveauToken();

                    $this->message(
                        'success',
                        'Paiement fournisseur enregistré avec succès.'
                    );

                    $this->rediriger('paiements_fournisseurs');

                } catch (Throwable $e) {
                    $erreur = $e->getMessage();
                }
            }
        }

        $this->afficher('paiements_fournisseurs/creer', [
            'factures' => $this->paiementFournisseur
                ->obtenirFacturesReglables(),
            'donnees' => $donnees,
            'erreur' => $erreur
        ]);
    }

    /**
     * Affiche l'historique des paiements d'une facture.
     */
    public function historique(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            $this->rediriger('paiements_fournisseurs');
        }

        $paiements = $this->paiementFournisseur
            ->obtenirPaiementsParFacture($id);

        $this->afficher('paiements_fournisseurs/historique', [
            'paiements' => $paiements,
            'idFacture' => $id
        ]);
    }
}
