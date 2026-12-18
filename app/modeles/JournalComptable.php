
<?php

class JournalComptable
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Récupérer tous les journaux
    public function obtenirTous(?string $recherche = null): array
    {
        $sql = "SELECT * FROM JOURNAL_COMPTABLE WHERE 1=1";
        $parametres = [];

        if ($recherche !== null && $recherche !== '') {
            $sql .= " AND (
                code_journal LIKE :recherche
                OR libelle_journal LIKE :recherche
                OR type_journal LIKE :recherche
            )";

            $parametres['recherche'] = '%' . $recherche . '%';
        }

        $sql .= " ORDER BY code_journal ASC";

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    // Ajouter un journal
    public function ajouter(array $donnees): bool
    {
        $sql = "INSERT INTO JOURNAL_COMPTABLE (
                    code_journal,
                    libelle_journal,
                    type_journal,
                    actif_journal
                ) VALUES (
                    :code_journal,
                    :libelle_journal,
                    :type_journal,
                    TRUE
                )";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute($donnees);
    }

    // Récupérer un journal par son identifiant
    public function obtenirParId(int $id): ?array
    {
        $sql = "SELECT * FROM JOURNAL_COMPTABLE
                WHERE id_journal = :id";

        $requete = $this->pdo->prepare($sql);
        $requete->execute(['id' => $id]);

        $journal = $requete->fetch();

        return $journal ?: null;
    }

    // Modifier un journal
    public function modifier(int $id, array $donnees): bool
    {
        $sql = "UPDATE JOURNAL_COMPTABLE SET
                    code_journal = :code_journal,
                    libelle_journal = :libelle_journal,
                    type_journal = :type_journal
                WHERE id_journal = :id";

        $donnees['id'] = $id;

        $requete = $this->pdo->prepare($sql);

        return $requete->execute($donnees);
    }

    // Activer ou désactiver un journal
    public function changerStatut(int $id, bool $actif): bool
    {
        $sql = "UPDATE JOURNAL_COMPTABLE
                SET actif_journal = :actif
                WHERE id_journal = :id";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute([
            'actif' => $actif,
            'id' => $id
        ]);
    }
}
