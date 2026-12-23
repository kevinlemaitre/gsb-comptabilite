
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

            $utilisateur['mot_de_passe'] = $nouveauHash;
        }

        $utilisateur['version_session'] = $this->calculerVersionSession(
            (int) $utilisateur['id_utilisateur'],
            $utilisateur['mot_de_passe'],
            $utilisateur['role'],
            $this->obtenirVersionAudit(
                (int) $utilisateur['id_utilisateur']
            )
        );

        unset($utilisateur['mot_de_passe']);

        return $utilisateur;
    }

    public function sessionValide(array $sessionUtilisateur): bool
    {
        $idUtilisateur = filter_var(
            $sessionUtilisateur['id_utilisateur'] ?? null,
            FILTER_VALIDATE_INT
        );
        $versionSession = $sessionUtilisateur['version_session'] ?? null;

        if (
            $idUtilisateur === false
            || $idUtilisateur === null
            || $idUtilisateur <= 0
            || !is_string($versionSession)
        ) {
            return false;
        }

        $requete = $this->pdo->prepare("
            SELECT
                u.role,
                u.mot_de_passe,
                u.actif_utilisateur,
                COALESCE((
                    SELECT MAX(a.id_audit)
                    FROM HISTORIQUE_AUDIT a
                    WHERE a.entite_concernee = 'UTILISATEUR'
                      AND a.id_entite = u.id_utilisateur
                      AND a.type_action IN (
                          'MODIFICATION',
                          'CHANGEMENT_STATUT'
                      )
                ), 0) AS version_audit
            FROM UTILISATEUR u
            WHERE u.id_utilisateur = :id
            LIMIT 1
        ");
        $requete->execute(['id' => $idUtilisateur]);
        $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$utilisateur || !(bool) $utilisateur['actif_utilisateur']) {
            return false;
        }

        $versionActuelle = $this->calculerVersionSession(
            $idUtilisateur,
            $utilisateur['mot_de_passe'],
            $utilisateur['role'],
            (int) $utilisateur['version_audit']
        );

        return hash_equals($versionActuelle, $versionSession);
    }

    private function obtenirVersionAudit(int $idUtilisateur): int
    {
        $requete = $this->pdo->prepare("
            SELECT COALESCE(MAX(id_audit), 0)
            FROM HISTORIQUE_AUDIT
            WHERE entite_concernee = 'UTILISATEUR'
              AND id_entite = :id
              AND type_action IN (
                  'MODIFICATION',
                  'CHANGEMENT_STATUT'
              )
        ");
        $requete->execute(['id' => $idUtilisateur]);

        return (int) $requete->fetchColumn();
    }

    private function calculerVersionSession(
        int $idUtilisateur,
        string $motDePasseHash,
        string $role,
        int $versionAudit
    ): string {
        return hash(
            'sha256',
            $idUtilisateur
                . "\0" . $motDePasseHash
                . "\0" . $role
                . "\0" . $versionAudit
        );
    }
}
