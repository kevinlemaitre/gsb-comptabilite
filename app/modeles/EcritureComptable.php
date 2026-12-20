
<?php

class EcritureComptable
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Récupère toutes les écritures comptables.
     */
    public function obtenirToutes(): array
    {
        $requete = $this->pdo->query("
            SELECT
                e.id_ecriture,
                e.numero_piece,
                e.date_ecriture,
                e.libelle_ecriture,
                e.date_saisie,
                e.statut_ecriture,
                j.code_journal,
                j.libelle_journal,
                ex.date_debut,
                ex.date_fin,
                u.nom_utilisateur,
                u.prenom_utilisateur,
                COALESCE(SUM(le.montant_debit), 0) AS total_debit,
                COALESCE(SUM(le.montant_credit), 0) AS total_credit
            FROM ECRITURE_COMPTABLE e
            INNER JOIN JOURNAL_COMPTABLE j
                ON e.id_journal = j.id_journal
            INNER JOIN EXERCICE_COMPTABLE ex
                ON e.id_exercice = ex.id_exercice
            LEFT JOIN UTILISATEUR u
                ON e.id_utilisateur = u.id_utilisateur
            LEFT JOIN LIGNE_ECRITURE le
                ON e.id_ecriture = le.id_ecriture
            GROUP BY
                e.id_ecriture,
                e.numero_piece,
                e.date_ecriture,
                e.libelle_ecriture,
                e.date_saisie,
                e.statut_ecriture,
                j.code_journal,
                j.libelle_journal,
                ex.date_debut,
                ex.date_fin,
                u.nom_utilisateur,
                u.prenom_utilisateur
            ORDER BY e.date_ecriture DESC, e.id_ecriture DESC
        ");

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère une écriture par son identifiant.
     */
    public function obtenirParId(int $idEcriture): ?array
    {
        $requete = $this->pdo->prepare("
            SELECT
                e.*,
                j.code_journal,
                j.libelle_journal,
                ex.date_debut,
                ex.date_fin,
                u.nom_utilisateur,
                u.prenom_utilisateur
            FROM ECRITURE_COMPTABLE e
            INNER JOIN JOURNAL_COMPTABLE j
                ON e.id_journal = j.id_journal
            INNER JOIN EXERCICE_COMPTABLE ex
                ON e.id_exercice = ex.id_exercice
            LEFT JOIN UTILISATEUR u
                ON e.id_utilisateur = u.id_utilisateur
            WHERE e.id_ecriture = :id
        ");

        $requete->execute([
            'id' => $idEcriture
        ]);

        $resultat = $requete->fetch(PDO::FETCH_ASSOC);

        return $resultat ?: null;
    }

    /**
     * Récupère les lignes comptables d'une écriture.
     */
    public function obtenirLignes(int $idEcriture): array
    {
        $requete = $this->pdo->prepare("
            SELECT
                le.id_ligne,
                le.libelle_ligne,
                le.montant_debit,
                le.montant_credit,
                le.ordre_ligne,
                cc.numero_compte,
                cc.libelle_compte
            FROM LIGNE_ECRITURE le
            INNER JOIN COMPTE_COMPTABLE cc
                ON le.id_compte = cc.id_compte
            WHERE le.id_ecriture = :id
            ORDER BY le.ordre_ligne ASC, le.id_ligne ASC
        ");

        $requete->execute([
            'id' => $idEcriture
        ]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }


/**
 * Récupère les lignes des écritures validées pour le journal comptable.
 */
public function obtenirJournalComptable(): array
{
    $requete = $this->pdo->query("
        SELECT
            e.id_ecriture,
            e.numero_piece,
            e.date_ecriture,
            e.libelle_ecriture,
            j.code_journal,
            j.libelle_journal,
            cc.numero_compte,
            cc.libelle_compte,
            le.libelle_ligne,
            le.montant_debit,
            le.montant_credit,
            le.ordre_ligne
        FROM ECRITURE_COMPTABLE e
        INNER JOIN JOURNAL_COMPTABLE j
            ON e.id_journal = j.id_journal
        INNER JOIN LIGNE_ECRITURE le
            ON e.id_ecriture = le.id_ecriture
        INNER JOIN COMPTE_COMPTABLE cc
            ON le.id_compte = cc.id_compte
        WHERE e.statut_ecriture = 'VALIDE'
        ORDER BY
            e.date_ecriture ASC,
            e.id_ecriture ASC,
            le.ordre_ligne ASC,
            le.id_ligne ASC
    ");

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}


    /**
     * Calcule les totaux débit et crédit d'une écriture.
     */
    public function calculerTotaux(int $idEcriture): array
    {
        $requete = $this->pdo->prepare("
            SELECT
                COALESCE(SUM(montant_debit), 0) AS total_debit,
                COALESCE(SUM(montant_credit), 0) AS total_credit
            FROM LIGNE_ECRITURE
            WHERE id_ecriture = :id
        ");

        $requete->execute([
            'id' => $idEcriture
        ]);

        return $requete->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Vérifie si une écriture est équilibrée.
     */
    public function estEquilibree(int $idEcriture): bool
{
    $requete = $this->pdo->prepare("
        SELECT
            COUNT(*) AS nombre_lignes,
            COALESCE(SUM(montant_debit), 0) AS total_debit,
            COALESCE(SUM(montant_credit), 0) AS total_credit
        FROM LIGNE_ECRITURE
        WHERE id_ecriture = :id
    ");

    $requete->execute(['id' => $idEcriture]);

    $totaux = $requete->fetch(PDO::FETCH_ASSOC);

    return (int) $totaux['nombre_lignes'] >= 2
        && round((float) $totaux['total_debit'], 2)
        === round((float) $totaux['total_credit'], 2);
}

public function valider(int $idEcriture): array
{
    try {
        $this->pdo->beginTransaction();

        // 1. Récupérer l'écriture et verrouiller son enregistrement
        $requete = $this->pdo->prepare("
            SELECT
                e.id_ecriture,
                e.date_ecriture,
                e.statut_ecriture,
                j.actif_journal,
                ex.date_debut,
                ex.date_fin,
                ex.statut_exercice
            FROM ECRITURE_COMPTABLE e
            INNER JOIN JOURNAL_COMPTABLE j
                ON e.id_journal = j.id_journal
            INNER JOIN EXERCICE_COMPTABLE ex
                ON e.id_exercice = ex.id_exercice
            WHERE e.id_ecriture = :id
            FOR UPDATE
        ");

        $requete->execute(['id' => $idEcriture]);
        $ecriture = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$ecriture) {
            throw new Exception("Écriture comptable introuvable.");
        }

        // 2. Vérifier le statut de l'écriture
        if ($ecriture['statut_ecriture'] !== 'BROUILLON') {
            throw new Exception(
                "Seules les écritures en brouillon peuvent être validées."
            );
        }

        // 3. Vérifier que le journal est actif
        if ((int) $ecriture['actif_journal'] !== 1) {
            throw new Exception("Le journal comptable est inactif.");
        }

        // 4. Vérifier que l'exercice est ouvert
        if ($ecriture['statut_exercice'] !== 'OUVERT') {
            throw new Exception("L'exercice comptable n'est pas ouvert.");
        }

        // 5. Vérifier que la date appartient à l'exercice
        if (
            $ecriture['date_ecriture'] < $ecriture['date_debut']
            || $ecriture['date_ecriture'] > $ecriture['date_fin']
        ) {
            throw new Exception(
                "La date de l'écriture ne correspond pas à l'exercice comptable."
            );
        }

        // 6. Vérifier les lignes comptables
        $requete = $this->pdo->prepare("
            SELECT
                COUNT(*) AS nombre_lignes,
                COALESCE(SUM(le.montant_debit), 0) AS total_debit,
                COALESCE(SUM(le.montant_credit), 0) AS total_credit,
                SUM(
                    CASE
                        WHEN le.montant_debit < 0
                            OR le.montant_credit < 0
                            OR NOT (
                                (le.montant_debit > 0 AND le.montant_credit = 0)
                                OR
                                (le.montant_credit > 0 AND le.montant_debit = 0)
                            )
                        THEN 1
                        ELSE 0
                    END
                ) AS lignes_invalides,
                SUM(
                    CASE
                        WHEN cc.actif_compte <> 1 THEN 1
                        ELSE 0
                    END
                ) AS comptes_inactifs
            FROM LIGNE_ECRITURE le
            INNER JOIN COMPTE_COMPTABLE cc
                ON le.id_compte = cc.id_compte
            WHERE le.id_ecriture = :id
            FOR UPDATE
        ");

        $requete->execute(['id' => $idEcriture]);
        $totaux = $requete->fetch(PDO::FETCH_ASSOC);

        if ((int) $totaux['nombre_lignes'] < 2) {
            throw new Exception(
                "Une écriture doit contenir au moins deux lignes."
            );
        }

        if ((int) $totaux['lignes_invalides'] > 0) {
            throw new Exception(
                "Certaines lignes comportent des montants incorrects."
            );
        }

        if ((int) $totaux['comptes_inactifs'] > 0) {
            throw new Exception(
                "Un ou plusieurs comptes comptables sont inactifs."
            );
        }

        // 7. Vérifier l'équilibre débit / crédit
        if (
            (float) $totaux['total_debit']
            !== (float) $totaux['total_credit']
        ) {
            throw new Exception(
                "L'écriture comptable n'est pas équilibrée."
            );
        }

        // 8. Valider définitivement l'écriture
        $requete = $this->pdo->prepare("
            UPDATE ECRITURE_COMPTABLE
            SET statut_ecriture = 'VALIDE'
            WHERE id_ecriture = :id
              AND statut_ecriture = 'BROUILLON'
        ");

        $requete->execute(['id' => $idEcriture]);

        if ($requete->rowCount() !== 1) {
            throw new Exception(
                "La validation de l'écriture a échoué."
            );
        }

        $this->pdo->commit();

        return [
            'succes' => true,
            'message' => 'Écriture comptable validée avec succès.'
        ];

    } catch (Throwable $e) {

        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        return [
            'succes' => false,
            'message' => $e->getMessage()
        ];
    }
}


public function obtenirGrandLivreParCompte(int $idCompte): array
{
    $requete = $this->pdo->prepare("
        SELECT
            e.id_ecriture,
            e.numero_piece,
            e.date_ecriture,
            e.libelle_ecriture,
            j.code_journal,
            cc.numero_compte,
            cc.libelle_compte,
            le.libelle_ligne,
            le.montant_debit,
            le.montant_credit
        FROM LIGNE_ECRITURE le
        INNER JOIN ECRITURE_COMPTABLE e
            ON le.id_ecriture = e.id_ecriture
        INNER JOIN JOURNAL_COMPTABLE j
            ON e.id_journal = j.id_journal
        INNER JOIN COMPTE_COMPTABLE cc
            ON le.id_compte = cc.id_compte
        WHERE
            e.statut_ecriture = 'VALIDE'
            AND le.id_compte = :id_compte
        ORDER BY
            e.date_ecriture ASC,
            e.id_ecriture ASC,
            le.ordre_ligne ASC
    ");

    $requete->execute([
        'id_compte' => $idCompte
    ]);

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}


public function obtenirBalanceGenerale(): array
{
    $requete = $this->pdo->query("
        SELECT
            cc.id_compte,
            cc.numero_compte,
            cc.libelle_compte,
            COALESCE(SUM(le.montant_debit), 0) AS total_debit,
            COALESCE(SUM(le.montant_credit), 0) AS total_credit
        FROM COMPTE_COMPTABLE cc
        INNER JOIN LIGNE_ECRITURE le
            ON cc.id_compte = le.id_compte
        INNER JOIN ECRITURE_COMPTABLE e
            ON le.id_ecriture = e.id_ecriture
        WHERE e.statut_ecriture = 'VALIDE'
        GROUP BY
            cc.id_compte,
            cc.numero_compte,
            cc.libelle_compte
        ORDER BY cc.numero_compte ASC
    ");

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}

}
