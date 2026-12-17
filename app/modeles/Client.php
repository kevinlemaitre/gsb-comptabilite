<?php

class Client
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function obtenirTous(): array
    {
        $sql = "SELECT * FROM CLIENT ORDER BY nom_client ASC";

        $requete = $this->pdo->prepare($sql);
        $requete->execute();

        return $requete->fetchAll();
    }


    public function ajouter(array $donnees): bool
    {
        $sql = "INSERT INTO CLIENT (
                nom_client,
                prenom_client,
                email_client,
                telephone_client,
                adresse_client,
                code_postal_client,
                ville_client
                ) VALUES (
                :nom,
                :prenom,
                :email,
                :telephone,
                :adresse,
                :code_postal,
                :ville
                )";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute([
            'nom' => $donnees['nom_client'],
            'prenom' => $donnees['prenom_client'],
            'email' => $donnees['email_client'],
            'telephone' => $donnees['telephone_client'],
            'adresse' => $donnees['adresse_client'],
            'code_postal' => $donnees['code_postal_client'],
            'ville' => $donnees['ville_client']
        ]);
    }

    // Récupérer un client par son identifiant
public function obtenirParId(int $id): ?array
{
    $sql = "SELECT * FROM CLIENT WHERE id_client = :id";

    $requete = $this->pdo->prepare($sql);
    $requete->execute(['id' => $id]);

    $client = $requete->fetch();

    return $client ?: null;
}

// Modifier les informations d'un client
public function modifier(int $id, array $donnees): bool
{
    $sql = "UPDATE CLIENT SET
                nom_client = :nom,
                prenom_client = :prenom,
                email_client = :email,
                telephone_client = :telephone,
                adresse_client = :adresse,
                code_postal_client = :code_postal,
                ville_client = :ville
            WHERE id_client = :id";

    $requete = $this->pdo->prepare($sql);

    return $requete->execute([
        'nom' => $donnees['nom_client'],
        'prenom' => $donnees['prenom_client'],
        'email' => $donnees['email_client'],
        'telephone' => $donnees['telephone_client'],
        'adresse' => $donnees['adresse_client'],
        'code_postal' => $donnees['code_postal_client'],
        'ville' => $donnees['ville_client'],
        'id' => $id
    ]);
}

// Activer un client
public function activer(int $id): bool
{
    $sql = "UPDATE CLIENT
            SET actif_client = TRUE
            WHERE id_client = :id";

    $requete = $this->pdo->prepare($sql);

    return $requete->execute(['id' => $id]);
}

// Désactiver un client
public function desactiver(int $id): bool
{
    $sql = "UPDATE CLIENT
            SET actif_client = FALSE
            WHERE id_client = :id";

    $requete = $this->pdo->prepare($sql);

    return $requete->execute(['id' => $id]);
}

}