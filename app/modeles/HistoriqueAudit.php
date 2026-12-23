
<?php

class HistoriqueAudit
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Enregistre une action dans l'historique.
     */
    public function enregistrer(
        string $typeAction,
        string $description,
        ?string $entite = null,
        ?int $idEntite = null,
        ?array $anciennesValeurs = null,
        ?array $nouvellesValeurs = null
    ): bool {
        $idUtilisateur = $_SESSION['utilisateur']['id_utilisateur'] ?? null;

        if ($idUtilisateur !== null) {
            $idUtilisateur = filter_var(
                $idUtilisateur,
                FILTER_VALIDATE_INT
            );

            if ($idUtilisateur === false) {
                $idUtilisateur = null;
            }
        }

        $anciennesJson = $anciennesValeurs !== null
            ? json_encode(
                $anciennesValeurs,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            )
            : null;

        $nouvellesJson = $nouvellesValeurs !== null
            ? json_encode(
                $nouvellesValeurs,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            )
            : null;

        $requete = $this->pdo->prepare("
            INSERT INTO HISTORIQUE_AUDIT (
                type_action,
                description_action,
                entite_concernee,
                id_entite,
                anciennes_valeurs,
                nouvelles_valeurs,
                adresse_ip,
                id_utilisateur
            ) VALUES (
                :type_action,
                :description_action,
                :entite,
                :id_entite,
                :anciennes_valeurs,
                :nouvelles_valeurs,
                :adresse_ip,
                :id_utilisateur
            )
        ");

        $enregistrementReussi = $requete->execute([
            'type_action' => strtoupper($typeAction),
            'description_action' => $description,
            'entite' => $entite,
            'id_entite' => $idEntite,
            'anciennes_valeurs' => $anciennesJson,
            'nouvelles_valeurs' => $nouvellesJson,
            'adresse_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'id_utilisateur' => $idUtilisateur
        ]);

        if (!$enregistrementReussi) {
            throw new RuntimeException(
                "L’événement d’audit n’a pas pu être enregistré."
            );
        }

        return true;
    }

    /**
     * Récupère les événements avec filtres facultatifs.
     */
    public function obtenirTous(array $filtres = []): array
    {
        $sql = "
            SELECT
                a.*,
                u.nom_utilisateur,
                u.prenom_utilisateur
            FROM HISTORIQUE_AUDIT a
            LEFT JOIN UTILISATEUR u
                ON u.id_utilisateur = a.id_utilisateur
            WHERE 1 = 1
        ";

        $parametres = [];

        if (!empty($filtres['type_action'])) {
            $sql .= " AND a.type_action = :type_action";
            $parametres['type_action'] = $filtres['type_action'];
        }

        if (!empty($filtres['entite'])) {
            $sql .= " AND a.entite_concernee = :entite";
            $parametres['entite'] = $filtres['entite'];
        }

        if (!empty($filtres['date_debut'])) {
            $sql .= " AND a.date_action >= :date_debut";
            $parametres['date_debut'] =
                $filtres['date_debut'] . ' 00:00:00';
        }

        if (!empty($filtres['date_fin'])) {
            $dateFinExclusive = DateTime::createFromFormat(
                '!Y-m-d',
                $filtres['date_fin']
            );

            if ($dateFinExclusive !== false) {
                $dateFinExclusive->modify('+1 day');
                $sql .= " AND a.date_action < :date_fin";
                $parametres['date_fin'] =
                    $dateFinExclusive->format('Y-m-d 00:00:00');
            }
        }

        $sql .= " ORDER BY a.date_action DESC, a.id_audit DESC";

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère un événement par son identifiant.
     */
    public function obtenirParId(int $id): ?array
    {
        $requete = $this->pdo->prepare("
            SELECT
                a.*,
                u.nom_utilisateur,
                u.prenom_utilisateur
            FROM HISTORIQUE_AUDIT a
            LEFT JOIN UTILISATEUR u
                ON u.id_utilisateur = a.id_utilisateur
            WHERE a.id_audit = :id
        ");

        $requete->execute(['id' => $id]);

        $resultat = $requete->fetch(PDO::FETCH_ASSOC);

        return $resultat ?: null;
    }
}
