
<?php

class PaiementFournisseur
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Récupère les factures fournisseurs pouvant être réglées.
     */
    public function obtenirFacturesReglables(): array
    {
        $requete = $this->pdo->query("
            SELECT
                f.id_facture_fournisseur,
                f.numero_facture_fournisseur,
                f.date_emission_fournisseur,
                f.date_echeance_fournisseur,
                f.montant_ttc_fournisseur,
                fr.raison_sociale,
                COALESCE(SUM(p.montant_paiement_fournisseur), 0)
                    AS montant_paye,
                f.montant_ttc_fournisseur -
                    COALESCE(SUM(p.montant_paiement_fournisseur), 0)
                    AS reste_du
            FROM FACTURE_FOURNISSEUR f
            INNER JOIN FOURNISSEUR fr
                ON fr.id_fournisseur = f.id_fournisseur
            INNER JOIN ECRITURE_COMPTABLE e
                ON e.id_ecriture = f.id_ecriture
            LEFT JOIN PAIEMENT_FOURNISSEUR p
                ON p.id_facture_fournisseur = f.id_facture_fournisseur
            WHERE f.statut_fournisseur = 'EN_ATTENTE'
              AND e.statut_ecriture = 'VALIDE'
            GROUP BY
                f.id_facture_fournisseur,
                f.numero_facture_fournisseur,
                f.date_emission_fournisseur,
                f.date_echeance_fournisseur,
                f.montant_ttc_fournisseur,
                fr.raison_sociale
            HAVING reste_du > 0
            ORDER BY f.date_echeance_fournisseur ASC
        ");

        return $requete->fetchAll();
    }

    /**
     * Récupère les paiements d'une facture fournisseur.
     */
    public function obtenirPaiementsParFacture(int $idFacture): array
    {
        $requete = $this->pdo->prepare("
            SELECT
                p.*,
                e.numero_piece,
                e.statut_ecriture
            FROM PAIEMENT_FOURNISSEUR p
            INNER JOIN ECRITURE_COMPTABLE e
                ON e.id_ecriture = p.id_ecriture
            WHERE p.id_facture_fournisseur = :id
            ORDER BY
                p.date_paiement_fournisseur DESC,
                p.id_paiement_fournisseur DESC
        ");

        $requete->execute(['id' => $idFacture]);

        return $requete->fetchAll();
    }

    /**
     * Recherche l'exercice ouvert correspondant à une date.
     */
    private function obtenirExercice(string $date): ?array
    {
        $requete = $this->pdo->prepare("
            SELECT id_exercice
            FROM EXERCICE_COMPTABLE
            WHERE statut_exercice = 'OUVERT'
              AND :date BETWEEN date_debut AND date_fin
            LIMIT 1
        ");

        $requete->execute(['date' => $date]);

        $exercice = $requete->fetch();

        return $exercice ?: null;
    }

    /**
     * Recherche un compte actif par son numéro.
     */
    private function obtenirCompte(string $numero): ?int
    {
        $requete = $this->pdo->prepare("
            SELECT id_compte
            FROM COMPTE_COMPTABLE
            WHERE numero_compte = :numero
              AND actif_compte = 1
            LIMIT 1
        ");

        $requete->execute(['numero' => $numero]);

        $id = $requete->fetchColumn();

        return $id !== false ? (int) $id : null;
    }

    /**
     * Génère le prochain numéro de pièce du journal BQ.
     */
    private function genererNumeroPiece(
        int $idJournal,
        string $annee
    ): string {
        $requete = $this->pdo->prepare("
            SELECT numero_piece
            FROM ECRITURE_COMPTABLE
            WHERE id_journal = :journal
              AND numero_piece LIKE :prefixe
            ORDER BY numero_piece DESC
            LIMIT 1
        ");

        $prefixe = 'BQ-' . $annee . '-%';

        $requete->execute([
            'journal' => $idJournal,
            'prefixe' => $prefixe
        ]);

        $dernierNumero = $requete->fetchColumn();

        $sequence = 1;

        if ($dernierNumero !== false) {
            $parties = explode('-', $dernierNumero);
            $sequence = ((int) end($parties)) + 1;
        }

        return sprintf('BQ-%s-%03d', $annee, $sequence);
    }

    /**
     * Crée l'écriture comptable du paiement fournisseur.
     *
     * Débit : 401 Fournisseurs
     * Crédit : 512 Banque
     */
    private function creerEcriture(
        string $numero,
        string $date,
        float $montant,
        int $idUtilisateur,
        int $idJournal,
        int $idExercice
    ): int {
        $idCompte401 = $this->obtenirCompte('401');
        $idCompte512 = $this->obtenirCompte('512');

        if (!$idCompte401 || !$idCompte512) {
            throw new RuntimeException(
                "Le compte 401 ou 512 est absent ou inactif."
            );
        }

        $requete = $this->pdo->prepare("
            INSERT INTO ECRITURE_COMPTABLE (
                numero_piece,
                date_ecriture,
                libelle_ecriture,
                statut_ecriture,
                id_utilisateur,
                id_journal,
                id_exercice
            ) VALUES (
                :numero,
                :date,
                :libelle,
                'BROUILLON',
                :utilisateur,
                :journal,
                :exercice
            )
        ");

        $requete->execute([
            'numero' => $numero,
            'date' => $date,
            'libelle' => 'Paiement fournisseur ' . $numero,
            'utilisateur' => $idUtilisateur,
            'journal' => $idJournal,
            'exercice' => $idExercice
        ]);

        $idEcriture = (int) $this->pdo->lastInsertId();

        $lignes = [
            [
                'libelle' => 'Règlement dette fournisseur',
                'debit' => $montant,
                'credit' => 0,
                'compte' => $idCompte401
            ],
            [
                'libelle' => 'Décaissement bancaire',
                'debit' => 0,
                'credit' => $montant,
                'compte' => $idCompte512
            ]
        ];

        $requeteLigne = $this->pdo->prepare("
            INSERT INTO LIGNE_ECRITURE (
                libelle_ligne,
                montant_debit,
                montant_credit,
                ordre_ligne,
                id_ecriture,
                id_compte
            ) VALUES (
                :libelle,
                :debit,
                :credit,
                :ordre,
                :ecriture,
                :compte
            )
        ");

        foreach ($lignes as $index => $ligne) {
            $requeteLigne->execute([
                'libelle' => $ligne['libelle'],
                'debit' => $ligne['debit'],
                'credit' => $ligne['credit'],
                'ordre' => $index + 1,
                'ecriture' => $idEcriture,
                'compte' => $ligne['compte']
            ]);
        }

        return $idEcriture;
    }

    /**
     * Enregistre un paiement fournisseur et son écriture comptable.
     */
    public function ajouter(
        array $donnees,
        int $idUtilisateur
    ): int {
        if ($idUtilisateur <= 0) {
            throw new InvalidArgumentException(
                "Utilisateur non valide."
            );
        }

        $idFacture = (int) ($donnees['id_facture_fournisseur'] ?? 0);
        $montantSaisi = $donnees['montant'] ?? null;
        $date = trim($donnees['date_paiement'] ?? '');
        $mode = trim($donnees['mode_paiement'] ?? '');
        $reference = trim($donnees['reference_paiement'] ?? '');

        if ($idFacture <= 0) {
            throw new InvalidArgumentException(
                "Facture fournisseur non valide."
            );
        }

        if (
            $montantSaisi === null
            || !is_numeric($montantSaisi)
            || !is_finite((float) $montantSaisi)
        ) {
            throw new InvalidArgumentException(
                "Le montant du paiement est invalide."
            );
        }

        $montantCentimes = (int) round(
            (float) $montantSaisi * 100
        );

        if ($montantCentimes <= 0) {
            throw new InvalidArgumentException(
                "Le montant doit être strictement positif."
            );
        }

        $montant = $montantCentimes / 100;

        $dateObjet = DateTime::createFromFormat('!Y-m-d', $date);

        if (
            !$dateObjet
            || $dateObjet->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                "La date du paiement est invalide."
            );
        }

        if ($mode === '' || strlen($mode) > 50) {
            throw new InvalidArgumentException(
                "Le mode de paiement est obligatoire et limité à 50 caractères."
            );
        }

        if (strlen($reference) > 100) {
            throw new InvalidArgumentException(
                "La référence du paiement ne doit pas dépasser 100 caractères."
            );
        }

        $this->pdo->beginTransaction();

        try {
            // Verrouille la facture pendant toute l'opération.
            $requete = $this->pdo->prepare("
                SELECT
                    f.*,
                    e.statut_ecriture
                FROM FACTURE_FOURNISSEUR f
                INNER JOIN ECRITURE_COMPTABLE e
                    ON e.id_ecriture = f.id_ecriture
                WHERE f.id_facture_fournisseur = :id
                FOR UPDATE
            ");

            $requete->execute(['id' => $idFacture]);

            $facture = $requete->fetch();

            if (!$facture) {
                throw new RuntimeException(
                    "La facture fournisseur est introuvable."
                );
            }

            if (
                $facture['statut_fournisseur'] !== 'EN_ATTENTE'
                || $facture['statut_ecriture'] !== 'VALIDE'
            ) {
                throw new RuntimeException(
                    "Cette facture n'est pas validée et ne peut pas être réglée."
                );
            }

            // Calcule le cumul des paiements déjà enregistrés.
            $requete = $this->pdo->prepare("
                SELECT COALESCE(
                    SUM(montant_paiement_fournisseur), 0
                )
                FROM PAIEMENT_FOURNISSEUR
                WHERE id_facture_fournisseur = :id
            ");

            $requete->execute(['id' => $idFacture]);

            $totalPaye = (int) round(
                (float) $requete->fetchColumn() * 100
            );

            $totalFacture = (int) round(
                (float) $facture['montant_ttc_fournisseur'] * 100
            );

            $resteDu = $totalFacture - $totalPaye;

            if ($resteDu <= 0) {
                throw new RuntimeException(
                    "Cette facture est déjà intégralement réglée."
                );
            }

            if ($montantCentimes > $resteDu) {
                throw new RuntimeException(
                    "Le montant dépasse le reste dû de "
                    . number_format($resteDu / 100, 2, ',', ' ')
                    . " €."
                );
            }

            // Vérifie l'exercice correspondant à la date du paiement.
            $exercice = $this->obtenirExercice($date);

            if (!$exercice) {
                throw new RuntimeException(
                    "Aucun exercice ouvert ne correspond à la date du paiement."
                );
            }

            // Recherche le journal BQ et le verrouille.
            $requete = $this->pdo->prepare("
                SELECT id_journal
                FROM JOURNAL_COMPTABLE
                WHERE code_journal = 'BQ'
                  AND actif_journal = 1
                LIMIT 1
                FOR UPDATE
            ");

            $requete->execute();

            $idJournal = $requete->fetchColumn();

            if ($idJournal === false) {
                throw new RuntimeException(
                    "Le journal bancaire BQ est introuvable ou inactif."
                );
            }

            $idJournal = (int) $idJournal;

            $numero = $this->genererNumeroPiece(
                $idJournal,
                $dateObjet->format('Y')
            );

            // Crée l'écriture et ses deux lignes comptables.
            $idEcriture = $this->creerEcriture(
                $numero,
                $date,
                $montant,
                $idUtilisateur,
                $idJournal,
                (int) $exercice['id_exercice']
            );

            // Enregistre le paiement et son lien vers l'écriture.
            $requete = $this->pdo->prepare("
                INSERT INTO PAIEMENT_FOURNISSEUR (
                    date_paiement_fournisseur,
                    montant_paiement_fournisseur,
                    mode_paiement_fournisseur,
                    reference_paiement_fournisseur,
                    id_facture_fournisseur,
                    id_ecriture
                ) VALUES (
                    :date,
                    :montant,
                    :mode,
                    :reference,
                    :facture,
                    :ecriture
                )
            ");

            $requete->execute([
                'date' => $date,
                'montant' => $montant,
                'mode' => $mode,
                'reference' => $reference !== ''
                    ? $reference
                    : null,
                'facture' => $idFacture,
                'ecriture' => $idEcriture
            ]);

            $idPaiement = (int) $this->pdo->lastInsertId();

            // Met à jour le statut si la facture est intégralement réglée.
            $nouveauTotalPaye = $totalPaye + $montantCentimes;

            if ($nouveauTotalPaye >= $totalFacture) {
                $requete = $this->pdo->prepare("
                 UPDATE FACTURE_FOURNISSEUR
                SET statut_fournisseur = 'PAYEE'
                WHERE id_facture_fournisseur = :id
    ");

    $requete->execute([
        'id' => $idFacture
    ]);
}

            $this->pdo->commit();

            return $idPaiement;

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }
}
