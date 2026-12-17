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
}