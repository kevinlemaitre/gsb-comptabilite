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

}