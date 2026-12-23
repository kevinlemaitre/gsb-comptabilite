
<?php

require_once __DIR__ . '/HistoriqueAudit.php';
require_once __DIR__ . '/Montant.php';
require_once __DIR__ . '/ReglesComptables.php';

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
                COALESCE(p.total_paye, 0) AS montant_paye,
                f.montant_ttc_fournisseur -
                    COALESCE(p.total_paye, 0)
                    AS reste_du
            FROM FACTURE_FOURNISSEUR f
            INNER JOIN FOURNISSEUR fr
                ON fr.id_fournisseur = f.id_fournisseur
            INNER JOIN ECRITURE_COMPTABLE e
                ON e.id_ecriture = f.id_ecriture
            LEFT JOIN (
                SELECT
                    p.id_facture_fournisseur,
                    SUM(p.montant_paiement_fournisseur) AS total_paye
                FROM PAIEMENT_FOURNISSEUR p
                INNER JOIN ECRITURE_COMPTABLE pe
                    ON pe.id_ecriture = p.id_ecriture
                WHERE NOT EXISTS (
                    SELECT 1
                    FROM ECRITURE_COMPTABLE r
                    WHERE r.libelle_ecriture =
                        CONCAT('CONTREPASSATION ECRITURE #', pe.id_ecriture)
                      AND r.statut_ecriture = 'VALIDE'
                )
                GROUP BY p.id_facture_fournisseur
            ) p
                ON p.id_facture_fournisseur = f.id_facture_fournisseur
            WHERE f.statut_fournisseur = 'EN_ATTENTE'
              AND e.statut_ecriture = 'VALIDE'
              AND f.montant_ttc_fournisseur - COALESCE(p.total_paye, 0) > 0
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
            FOR UPDATE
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
        return ReglesComptables::prochainNumeroPiece(
            $this->pdo,
            $idJournal,
            'BQ-' . $annee
        );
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
        string $montant,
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

        ReglesComptables::validerLignes($lignes);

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

        $montantCentimes = Montant::versCentimes($montantSaisi, false);

        if (
            $montantCentimes <= 0
            || $montantCentimes > Montant::MONTANT_MAX_CENTIMES
        ) {
            throw new InvalidArgumentException(
                "Le montant doit être positif et inférieur à la limite autorisée."
            );
        }

        $montant = Montant::enDecimal($montantCentimes);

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



            if ($date < $facture['date_emission_fournisseur']) {
                throw new RuntimeException(
                    "La date du paiement ne peut pas précéder la date d'émission de la facture."
                );
            }

            $requete = $this->pdo->prepare("
                SELECT COUNT(*)
                FROM ECRITURE_COMPTABLE r
                WHERE r.statut_ecriture = 'BROUILLON'
                  AND (
                      r.libelle_ecriture =
                          CONCAT(:prefixe_facture, :id_ecriture)
                      OR r.libelle_ecriture IN (
                          SELECT CONCAT(:prefixe_paiement, pe.id_ecriture)
                          FROM PAIEMENT_FOURNISSEUR p
                          INNER JOIN ECRITURE_COMPTABLE pe
                              ON pe.id_ecriture = p.id_ecriture
                          WHERE p.id_facture_fournisseur = :id_facture
                      )
                  )
            ");
            $requete->execute([
                'prefixe_facture' => 'CONTREPASSATION ECRITURE #',
                'id_ecriture' => $facture['id_ecriture'],
                'prefixe_paiement' => 'CONTREPASSATION ECRITURE #',
                'id_facture' => $idFacture
            ]);

            if ((int) $requete->fetchColumn() > 0) {
                throw new RuntimeException(
                    'Une contrepassation liée à cette facture est en attente de validation.'
                );
            }

            // Calcule le cumul des paiements déjà enregistrés.
            $requete = $this->pdo->prepare("
                SELECT COALESCE(
                    SUM(p.montant_paiement_fournisseur), 0
                )
                FROM PAIEMENT_FOURNISSEUR p
                INNER JOIN ECRITURE_COMPTABLE pe
                    ON pe.id_ecriture = p.id_ecriture
                WHERE p.id_facture_fournisseur = :id
                  AND NOT EXISTS (
                      SELECT 1
                      FROM ECRITURE_COMPTABLE r
                      WHERE r.libelle_ecriture =
                          CONCAT(:prefixe, pe.id_ecriture)
                        AND r.statut_ecriture = 'VALIDE'
                  )
            ");

            $requete->execute([
                'id' => $idFacture,
                'prefixe' => 'CONTREPASSATION ECRITURE #'
            ]);

            $totalPaye = Montant::versCentimes(
                (string) $requete->fetchColumn()
            );

            $totalFacture = Montant::versCentimes(
                (string) $facture['montant_ttc_fournisseur']
            );

            if ($totalPaye > $totalFacture) {
                throw new RuntimeException(
                    'Le cumul des paiements existants dépasse le montant de la facture.'
                );
            }

            $resteDu = $totalFacture - $totalPaye;

            if ($resteDu <= 0) {
                throw new RuntimeException(
                    "Cette facture est déjà intégralement réglée."
                );
            }

            if ($montantCentimes > $resteDu) {
                throw new RuntimeException(
                    "Le montant dépasse le reste dû de "
                    . Montant::formaterCentimes($resteDu)
                    . "."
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

            if (ReglesComptables::numeroPieceExiste(
                $this->pdo,
                $idJournal,
                $numero
            )) {
                throw new RuntimeException(
                    'Le numéro de pièce généré existe déjà dans le journal bancaire.'
                );
            }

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

            $audit = new HistoriqueAudit($this->pdo);

            if (!$audit->enregistrer(
                'CREATION',
                'Création du paiement fournisseur',
                'PAIEMENT_FOURNISSEUR',
                $idPaiement,
                null,
                [
                    'date_paiement' => $date,
                    'montant' => $montant,
                    'mode_paiement' => $mode,
                    'reference_paiement' => $reference !== '' ? $reference : null,
                    'id_facture_fournisseur' => $idFacture,
                    'id_ecriture' => $idEcriture
                ]
            )) {
                throw new RuntimeException(
                    "La trace d’audit du paiement fournisseur n’a pas pu être enregistrée."
                );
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
