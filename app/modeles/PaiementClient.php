
<?php

class PaiementClient
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Récupère les factures clients pouvant être réglées.
     * Calcule également le montant déjà payé et le reste dû.
     */
    public function obtenirFacturesReglables(): array
    {
        $requete = $this->pdo->query("
            SELECT
                f.id_facture_client,
                f.numero_facture_client,
                f.date_emission_client,
                f.date_echeance_client,
                f.montant_ttc_client,
                c.nom_client,
                c.prenom_client,
                COALESCE(SUM(p.montant_paiement_client), 0)
                    AS montant_paye,
                f.montant_ttc_client -
                    COALESCE(SUM(p.montant_paiement_client), 0)
                    AS reste_du
            FROM FACTURE_CLIENT f
            INNER JOIN CLIENT c
                ON c.id_client = f.id_client
            INNER JOIN ECRITURE_COMPTABLE e
                ON e.id_ecriture = f.id_ecriture
            LEFT JOIN PAIEMENT_CLIENT p
                ON p.id_facture_client = f.id_facture_client
            WHERE f.statut_client = 'EN_ATTENTE'
              AND e.statut_ecriture = 'VALIDE'
            GROUP BY
                f.id_facture_client,
                f.numero_facture_client,
                f.date_emission_client,
                f.date_echeance_client,
                f.montant_ttc_client,
                c.nom_client,
                c.prenom_client
            HAVING reste_du > 0
            ORDER BY f.date_echeance_client ASC
        ");

        return $requete->fetchAll();
    }

    /**
     * Récupère les paiements d'une facture.
     */
    public function obtenirPaiementsParFacture(int $idFacture): array
    {
        $requete = $this->pdo->prepare("
            SELECT
                p.*,
                e.numero_piece,
                e.statut_ecriture
            FROM PAIEMENT_CLIENT p
            INNER JOIN ECRITURE_COMPTABLE e
                ON e.id_ecriture = p.id_ecriture
            WHERE p.id_facture_client = :id
            ORDER BY p.date_paiement_client DESC,
                     p.id_paiement_client DESC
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
     * Le verrouillage du journal évite les numéros concurrents.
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
     * Crée l'écriture comptable du paiement client.
     *
     * Débit : 512 Banque
     * Crédit : 411 Clients
     */
    private function creerEcriture(
        string $numero,
        string $date,
        float $montant,
        int $idUtilisateur,
        int $idJournal,
        int $idExercice
    ): int {
        $idCompte512 = $this->obtenirCompte('512');
        $idCompte411 = $this->obtenirCompte('411');

        if (!$idCompte512 || !$idCompte411) {
            throw new RuntimeException(
                "Le compte 512 ou 411 est absent ou inactif."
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
            'libelle' => 'Paiement client ' . $numero,
            'utilisateur' => $idUtilisateur,
            'journal' => $idJournal,
            'exercice' => $idExercice
        ]);

        $idEcriture = (int) $this->pdo->lastInsertId();

        $lignes = [
            [
                'libelle' => 'Encaissement client',
                'debit' => $montant,
                'credit' => 0,
                'compte' => $idCompte512
            ],
            [
                'libelle' => 'Règlement créance client',
                'debit' => 0,
                'credit' => $montant,
                'compte' => $idCompte411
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
     * Enregistre un paiement client et son écriture comptable.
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

        $idFacture = (int) ($donnees['id_facture_client'] ?? 0);
        $montantSaisi = $donnees['montant'] ?? null;
        $date = trim($donnees['date_paiement'] ?? '');
        $mode = trim($donnees['mode_paiement'] ?? '');
        $reference = trim($donnees['reference_paiement'] ?? '');

        if ($idFacture <= 0) {
            throw new InvalidArgumentException(
                "Facture client non valide."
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
                FROM FACTURE_CLIENT f
                INNER JOIN ECRITURE_COMPTABLE e
                    ON e.id_ecriture = f.id_ecriture
                WHERE f.id_facture_client = :id
                FOR UPDATE
            ");

            $requete->execute(['id' => $idFacture]);

            $facture = $requete->fetch();

            if (!$facture) {
                throw new RuntimeException(
                    "La facture client est introuvable."
                );
            }

            if (
                $facture['statut_client'] !== 'EN_ATTENTE'
                || $facture['statut_ecriture'] !== 'VALIDE'
            ) {
                throw new RuntimeException(
                    "Cette facture n'est pas validée et ne peut pas être réglée."
                );
            }

            // Calcule le cumul des paiements déjà enregistrés.
            $requete = $this->pdo->prepare("
                SELECT COALESCE(
                    SUM(montant_paiement_client), 0
                )
                FROM PAIEMENT_CLIENT
                WHERE id_facture_client = :id
            ");

            $requete->execute(['id' => $idFacture]);

            $totalPaye = (int) round(
                (float) $requete->fetchColumn() * 100
            );

            $totalFacture = (int) round(
                (float) $facture['montant_ttc_client'] * 100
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

            // Recherche le journal BQ et le verrouille pour
            // sécuriser la numérotation commune des paiements.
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
                INSERT INTO PAIEMENT_CLIENT (
                    date_paiement_client,
                    montant_paiement_client,
                    mode_paiement_client,
                    reference_paiement_client,
                    id_facture_client,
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
                    UPDATE FACTURE_CLIENT
                    SET statut_client = 'PAYEE'
                    WHERE id_facture_client = :id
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
