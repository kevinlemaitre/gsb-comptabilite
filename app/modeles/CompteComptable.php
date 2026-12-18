
<?php

class CompteComptable
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Récupère les comptes comptables.
     * Possibilité de filtrer par classe et par recherche.
     */
    public function obtenirTous(
        ?int $classe = null,
        ?string $recherche = null
    ): array {
        $sql = "SELECT * FROM COMPTE_COMPTABLE WHERE 1=1";
        $parametres = [];

        if ($classe !== null) {
            $sql .= " AND classe = :classe";
            $parametres['classe'] = $classe;
        }

        if ($recherche !== null && $recherche !== '') {
            $sql .= " AND (
                numero_compte LIKE :recherche
                OR libelle_compte LIKE :recherche
            )";

            $parametres['recherche'] = '%' . $recherche . '%';
        }

        $sql .= " ORDER BY numero_compte ASC";

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    /**
     * Ajoute un nouveau compte comptable.
     */
    public function ajouter(array $donnees): bool
    {
        $sql = "INSERT INTO COMPTE_COMPTABLE (
                    numero_compte,
                    libelle_compte,
                    classe,
                    compte_parent,
                    actif_compte
                ) VALUES (
                    :numero_compte,
                    :libelle_compte,
                    :classe,
                    :compte_parent,
                    TRUE
                )";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute($donnees);
    }

    /**
     * Récupère un compte grâce à son identifiant.
     */
    public function obtenirParId(int $id): ?array
    {
        $sql = "SELECT * FROM COMPTE_COMPTABLE
                WHERE id_compte = :id";

        $requete = $this->pdo->prepare($sql);
        $requete->execute(['id' => $id]);

        $compte = $requete->fetch();

        return $compte ?: null;
    }

    /**
     * Modifie un compte comptable.
     */
    public function modifier(int $id, array $donnees): bool
    {
        $sql = "UPDATE COMPTE_COMPTABLE SET
                    numero_compte = :numero_compte,
                    libelle_compte = :libelle_compte,
                    classe = :classe,
                    compte_parent = :compte_parent
                WHERE id_compte = :id";

        $donnees['id'] = $id;

        $requete = $this->pdo->prepare($sql);

        return $requete->execute($donnees);
    }

    /**
     * Active ou désactive un compte comptable.
     */
    public function changerStatut(int $id, bool $actif): bool
    {
        $sql = "UPDATE COMPTE_COMPTABLE
                SET actif_compte = :actif
                WHERE id_compte = :id";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute([
            'actif' => $actif,
            'id' => $id
        ]);
    }
}
