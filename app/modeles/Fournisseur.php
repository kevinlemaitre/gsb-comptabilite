
<?php

class Fournisseur
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Récupérer tous les fournisseurs
    public function obtenirTous(): array
    {
        $sql = "SELECT * FROM FOURNISSEUR
                ORDER BY raison_sociale ASC";

        $requete = $this->pdo->prepare($sql);
        $requete->execute();

        return $requete->fetchAll();
    }

    // Ajouter un fournisseur
    public function ajouter(array $donnees): bool
    {
        $sql = "INSERT INTO FOURNISSEUR (
                    raison_sociale,
                    siret,
                    email_fournisseur,
                    telephone_fournisseur,
                    adresse_fournisseur,
                    code_postal_fournisseur,
                    ville_fournisseur
                ) VALUES (
                    :raison_sociale,
                    :siret,
                    :email_fournisseur,
                    :telephone_fournisseur,
                    :adresse_fournisseur,
                    :code_postal_fournisseur,
                    :ville_fournisseur
                )";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute($donnees);
    }

    // Récupérer un fournisseur par son identifiant
    public function obtenirParId(int $id): ?array
    {
        $sql = "SELECT * FROM FOURNISSEUR
                WHERE id_fournisseur = :id";

        $requete = $this->pdo->prepare($sql);
        $requete->execute(['id' => $id]);

        $fournisseur = $requete->fetch();

        return $fournisseur ?: null;
    }

    // Modifier un fournisseur
    public function modifier(int $id, array $donnees): bool
    {
        $sql = "UPDATE FOURNISSEUR SET
                    raison_sociale = :raison_sociale,
                    siret = :siret,
                    email_fournisseur = :email_fournisseur,
                    telephone_fournisseur = :telephone_fournisseur,
                    adresse_fournisseur = :adresse_fournisseur,
                    code_postal_fournisseur = :code_postal_fournisseur,
                    ville_fournisseur = :ville_fournisseur
                WHERE id_fournisseur = :id";

        $donnees['id'] = $id;

        $requete = $this->pdo->prepare($sql);

        return $requete->execute($donnees);
    }
}
