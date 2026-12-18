
<?php

class Authentification
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function connecter(string $email, string $motDePasse): ?array
    {
        $requete = $this->pdo->prepare(
            "SELECT *
             FROM UTILISATEUR
             WHERE email_utilisateur = :email
             LIMIT 1"
        );

        $requete->execute(['email' => $email]);

        $utilisateur = $requete->fetch();

        if (!$utilisateur) {
            return null;
        }

        if (!(bool) $utilisateur['actif_utilisateur']) {
            return null;
        }

        if (!password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            return null;
        }

        if (password_needs_rehash(
            $utilisateur['mot_de_passe'],
            PASSWORD_DEFAULT
        )) {
            $nouveauHash = password_hash(
                $motDePasse,
                PASSWORD_DEFAULT
            );

            $miseAJour = $this->pdo->prepare(
                "UPDATE UTILISATEUR
                 SET mot_de_passe = :mot_de_passe
                 WHERE id_utilisateur = :id"
            );

            $miseAJour->execute([
                'mot_de_passe' => $nouveauHash,
                'id' => $utilisateur['id_utilisateur']
            ]);
        }

        unset($utilisateur['mot_de_passe']);

        return $utilisateur;
    }
}
