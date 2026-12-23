
<?php

class Utilisateur
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function obtenirTous(?string $recherche = null): array
    {
        $sql = "SELECT
                    id_utilisateur,
                    nom_utilisateur,
                    prenom_utilisateur,
                    email_utilisateur,
                    role,
                    date_creation,
                    actif_utilisateur
                FROM UTILISATEUR
                WHERE 1=1";

        $parametres = [];

        if ($recherche !== null && $recherche !== '') {
            $sql .= " AND (
                nom_utilisateur LIKE :recherche
                OR prenom_utilisateur LIKE :recherche
                OR email_utilisateur LIKE :recherche
                OR role LIKE :recherche
            )";

            $parametres['recherche'] = '%' . $recherche . '%';
        }

        $sql .= " ORDER BY nom_utilisateur, prenom_utilisateur";

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    public function obtenirParId(int $id): ?array
    {
        $requete = $this->pdo->prepare(
            "SELECT
                id_utilisateur,
                nom_utilisateur,
                prenom_utilisateur,
                email_utilisateur,
                role,
                date_creation,
                actif_utilisateur
             FROM UTILISATEUR
             WHERE id_utilisateur = :id"
        );

        $requete->execute(['id' => $id]);

        $utilisateur = $requete->fetch();

        return $utilisateur ?: null;
    }

    public function obtenirParEmail(string $email): ?array
    {
        $requete = $this->pdo->prepare(
            "SELECT *
             FROM UTILISATEUR
             WHERE email_utilisateur = :email
             LIMIT 1"
        );

        $requete->execute(['email' => $email]);

        $utilisateur = $requete->fetch();

        return $utilisateur ?: null;
    }

    public function ajouter(array $donnees): bool
    {
        $sql = "INSERT INTO UTILISATEUR (
                    nom_utilisateur,
                    prenom_utilisateur,
                    email_utilisateur,
                    mot_de_passe,
                    role,
                    actif_utilisateur
                ) VALUES (
                    :nom,
                    :prenom,
                    :email,
                    :mot_de_passe,
                    :role,
                    1
                )";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute([
            'nom' => $donnees['nom_utilisateur'],
            'prenom' => $donnees['prenom_utilisateur'],
            'email' => $donnees['email_utilisateur'],
            'mot_de_passe' => $donnees['mot_de_passe'],
            'role' => $donnees['role']
        ]);
    }

    public function modifier(int $id, array $donnees): bool
    {
        $sql = "UPDATE UTILISATEUR SET
                    nom_utilisateur = :nom,
                    prenom_utilisateur = :prenom,
                    email_utilisateur = :email,
                    role = :role
                WHERE id_utilisateur = :id";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute([
            'nom' => $donnees['nom_utilisateur'],
            'prenom' => $donnees['prenom_utilisateur'],
            'email' => $donnees['email_utilisateur'],
            'role' => $donnees['role'],
            'id' => $id
        ]);
    }

    public function changerMotDePasse(int $id, string $motDePasse): bool
    {
        $requete = $this->pdo->prepare(
            "UPDATE UTILISATEUR
             SET mot_de_passe = :mot_de_passe
             WHERE id_utilisateur = :id"
        );

        return $requete->execute([
            'mot_de_passe' => $motDePasse,
            'id' => $id
        ]);
    }

    public function changerStatut(int $id, bool $actif): bool
    {
        $requete = $this->pdo->prepare(
            "UPDATE UTILISATEUR
             SET actif_utilisateur = :actif
             WHERE id_utilisateur = :id"
        );

        return $requete->execute([
            'actif' => (int) $actif,
            'id' => $id
        ]);
    }

    public function verrouillerAdministrateursActifs(): int
    {
        $requete = $this->pdo->query("
            SELECT id_utilisateur
            FROM UTILISATEUR
            WHERE role = 'Administrateur'
              AND actif_utilisateur = 1
            FOR UPDATE
        ");

        return count($requete->fetchAll(PDO::FETCH_COLUMN));
    }

    public function emailExiste(string $email, ?int $idExclu = null): bool
    {
        $sql = "SELECT COUNT(*)
                FROM UTILISATEUR
                WHERE email_utilisateur = :email";

        $parametres = ['email' => $email];

        if ($idExclu !== null) {
            $sql .= " AND id_utilisateur != :id";
            $parametres['id'] = $idExclu;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn() > 0;
    }
}
