
<?php

require_once __DIR__ . '/../modeles/FactureClient.php';

class FactureClientControlleur
{
    private PDO $pdo;
    private FactureClient $factureClient;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->factureClient = new FactureClient($pdo);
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

    private function nettoyerDonnees(): array
    {
        return [
            'numero' => trim($_POST['numero'] ?? ''),
            'date_emission' => trim($_POST['date_emission'] ?? ''),
            'date_echeance' => trim($_POST['date_echeance'] ?? ''),
            'montant_ht' => str_replace(',', '.', trim($_POST['montant_ht'] ?? '')),
            'id_client' => filter_var($_POST['id_client'] ?? null, FILTER_VALIDATE_INT)
        ];
    }

    private function validerDonnees(array $donnees): ?string
    {
        if (
            $donnees['numero'] === ''
            || strlen($donnees['numero']) > 50
            || $donnees['id_client'] === false
            || $donnees['id_client'] === null
            || $donnees['id_client'] <= 0
        ) {
            return "Veuillez remplir correctement les champs obligatoires.";
        }

        foreach (['date_emission', 'date_echeance'] as $champ) {
            $date = DateTime::createFromFormat('!Y-m-d', $donnees[$champ]);

            if (!$date || $date->format('Y-m-d') !== $donnees[$champ]) {
                return "Une date renseignée est invalide.";
            }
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
            return "Le montant HT doit être supérieur à zéro et valide.";
        }

        if ($donnees['date_echeance'] < $donnees['date_emission']) {
            return "La date d'échéance doit être postérieure ou égale à la date d'émission.";
        }

        return null;
    }

    private function message(string $type, string $texte): void
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $texte
        ];
    }

    public function index(): void
    {
        $recherche = $_GET['recherche'] ?? null;
        $statut = $_GET['statut'] ?? null;

        $factures = $this->factureClient->obtenirToutes(
            $recherche,
            $statut
        );

        $this->afficher('factures_clients/index', [
            'factures' => $factures,
            'recherche' => $recherche,
            'statut' => $statut
        ]);
    }

    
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
                $idUtilisateur = (int) ($_SESSION['utilisateur']['id_utilisateur'] ?? 0);

                $id = $this->factureClient->ajouter(
                    $donnees,
                    $idUtilisateur
                );

                // Enregistrer la création dans l'historique d'audit
                if ($id) {
                    require_once __DIR__ . '/../modeles/HistoriqueAudit.php';

                    $audit = new HistoriqueAudit($this->pdo);

                    $audit->enregistrer(
                        'CREATION',
                        'Création de la facture client',
                        'FACTURE_CLIENT',
                        (int) $id
                    );
                }

                $this->nouveauToken();
                $this->message('success', 'Facture créée avec succès.');

                $this->rediriger('details_facture_client&id=' . $id);

            } catch (Throwable $e) {
                $erreur = $e->getMessage();
            }
        }
    }

    $this->afficher('factures_clients/creer', [
        'clients' => $this->factureClient->obtenirClientsActifs(),
        'donnees' => $donnees,
        'erreur' => $erreur,
        'tauxTVA' => 20
    ]);
}


    public function modifier(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            $this->rediriger('factures_clients');
        }

        $facture = $this->factureClient->obtenirParId($id);

        if (!$facture || $facture['statut_client'] !== 'BROUILLON') {
            $this->message('error', 'Cette facture ne peut pas être modifiée.');
            $this->rediriger('details_facture_client&id=' . $id);
        }

        $erreur = null;
        $donnees = [
            'numero' => $facture['numero_facture_client'],
            'date_emission' => $facture['date_emission_client'],
            'date_echeance' => $facture['date_echeance_client'],
            'montant_ht' => $facture['montant_ht_client'],
            'id_client' => $facture['id_client']
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCSRF();

            $donnees = $this->nettoyerDonnees();
            $erreur = $this->validerDonnees($donnees);

            if ($erreur === null) {
                try {
                    $this->factureClient->modifier($id, $donnees);

                    $this->nouveauToken();
                    $this->message('success', 'Facture modifiée avec succès.');

                    $this->rediriger('details_facture_client&id=' . $id);

                } catch (Throwable $e) {
                    $erreur = $e->getMessage();
                }
            }
        }

        $this->afficher('factures_clients/modifier', [
            'facture' => $facture,
            'clients' => $this->factureClient->obtenirClientsActifs(),
            'donnees' => $donnees,
            'erreur' => $erreur
        ]);
    }

    public function details(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            $this->rediriger('factures_clients');
        }

        $facture = $this->factureClient->obtenirParId($id);

        if (!$facture) {
            $this->message('error', 'Facture introuvable.');
            $this->rediriger('factures_clients');
        }

        $lignes = $this->factureClient->obtenirLignesComptables($id);

        $this->afficher('factures_clients/details', [
            'facture' => $facture,
            'lignes' => $lignes
        ]);
    }
}
