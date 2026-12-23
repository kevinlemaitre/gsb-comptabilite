
<?php

require_once __DIR__ . '/../modeles/HistoriqueAudit.php';

class AuditControlleur
{
    private PDO $pdo;
    private HistoriqueAudit $audit;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->audit = new HistoriqueAudit($pdo);
    }

    public function index(): void
    {
        $typesAutorises = [
            'CONNEXION',
            'DECONNEXION',
            'CREATION',
            'MODIFICATION',
            'SUPPRESSION',
            'VALIDATION',
            'CONTREPASSATION',
            'CLOTURE',
            'CHANGEMENT_STATUT'
        ];

        $entitesAutorisees = [
            'UTILISATEUR',
            'CLIENT',
            'FOURNISSEUR',
            'FACTURE_CLIENT',
            'FACTURE_FOURNISSEUR',
            'PAIEMENT_CLIENT',
            'PAIEMENT_FOURNISSEUR',
            'COMPTE_COMPTABLE',
            'JOURNAL_COMPTABLE',
            'EXERCICE_COMPTABLE',
            'ECRITURE_COMPTABLE'
        ];

        $typeAction = is_string($_GET['type_action'] ?? null)
            ? $_GET['type_action']
            : '';
        $entite = is_string($_GET['entite'] ?? null)
            ? $_GET['entite']
            : '';
        $dateDebut = is_string($_GET['date_debut'] ?? null)
            ? $_GET['date_debut']
            : '';
        $dateFin = is_string($_GET['date_fin'] ?? null)
            ? $_GET['date_fin']
            : '';

        if (!in_array($typeAction, $typesAutorises, true)) {
            $typeAction = '';
        }

        if (!in_array($entite, $entitesAutorisees, true)) {
            $entite = '';
        }

        $dateDebut = $this->dateValide($dateDebut);
        $dateFin = $this->dateValide($dateFin);

        if (
            $dateDebut !== '' &&
            $dateFin !== '' &&
            $dateDebut > $dateFin
        ) {
            $dateDebut = '';
            $dateFin = '';
        }

        $filtres = [
            'type_action' => $typeAction,
            'entite' => $entite,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin
        ];

        $evenements = $this->audit->obtenirTous($filtres);

        $this->afficher('index', [
            'evenements' => $evenements,
            'filtres' => $filtres,
            'typesAutorises' => $typesAutorises,
            'entitesAutorisees' => $entitesAutorisees
        ]);
    }

    private function dateValide(string $date): string
    {
        if ($date === '') {
            return '';
        }

        $dateObjet = DateTime::createFromFormat('!Y-m-d', $date);

        if (
            !$dateObjet ||
            $dateObjet->format('Y-m-d') !== $date
        ) {
            return '';
        }

        return $date;
    }

    private function afficher(string $vue, array $donnees = []): void
    {
        extract($donnees);

        ob_start();

        require __DIR__ . '/../vues/audit/' . $vue . '.php';

        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }
}
