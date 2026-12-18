
<?php

class ExerciceComptable
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function obtenirTous(?string $recherche = null): array
    {
        $sql = "SELECT * FROM EXERCICE_COMPTABLE WHERE 1=1";
        $parametres = [];

        if ($recherche !== null && $recherche !== '') {
            $sql .= " AND (
                libelle_exercice LIKE :recherche
                OR statut_exercice LIKE :recherche
            )";
            $parametres['recherche'] = '%' . $recherche . '%';
        }

        $sql .= " ORDER BY date_debut DESC";

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    public function obtenirParId(int $id): ?array
    {
        $requete = $this->pdo->prepare(
            "SELECT * FROM EXERCICE_COMPTABLE
             WHERE id_exercice = :id"
        );

        $requete->execute(['id' => $id]);
        $exercice = $requete->fetch();

        return $exercice ?: null;
    }

    public function verifierChevauchement(
        string $dateDebut,
        string $dateFin,
        ?int $idExclu = null
    ): bool {
        $sql = "SELECT COUNT(*) FROM EXERCICE_COMPTABLE
                WHERE date_debut <= :date_fin
                AND date_fin >= :date_debut";

        $parametres = [
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin
        ];

        if ($idExclu !== null) {
            $sql .= " AND id_exercice != :id";
            $parametres['id'] = $idExclu;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn() > 0;
    }

    public function ajouter(array $donnees): bool
    {
        $sql = "INSERT INTO EXERCICE_COMPTABLE (
                    libelle_exercice,
                    date_debut,
                    date_fin,
                    statut_exercice
                ) VALUES (
                    :libelle_exercice,
                    :date_debut,
                    :date_fin,
                    'OUVERT'
                )";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute($donnees);
    }

    public function modifier(int $id, array $donnees): bool
    {
        $sql = "UPDATE EXERCICE_COMPTABLE SET
                    libelle_exercice = :libelle_exercice,
                    date_debut = :date_debut,
                    date_fin = :date_fin
                WHERE id_exercice = :id
                AND statut_exercice != 'CLOTURE'";

        $donnees['id'] = $id;

        $requete = $this->pdo->prepare($sql);

        return $requete->execute($donnees);
    }

    public function changerStatut(int $id, string $statut): bool
    {
        $sql = "UPDATE EXERCICE_COMPTABLE
                SET statut_exercice = :statut
                WHERE id_exercice = :id
                AND statut_exercice != 'CLOTURE'";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute([
            'statut' => $statut,
            'id' => $id
        ]);
    }

    public function cloturer(int $id): bool
    {
        $sql = "UPDATE EXERCICE_COMPTABLE
                SET statut_exercice = 'CLOTURE',
                    date_cloture = CURDATE()
                WHERE id_exercice = :id
                AND statut_exercice = 'OUVERT'";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute(['id' => $id]);
    }
}
