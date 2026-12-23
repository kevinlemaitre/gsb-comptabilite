
<?php

require_once __DIR__ . '/Montant.php';
require_once __DIR__ . '/ReglesComptables.php';

class FactureFournisseur
{
    private PDO $pdo;

    private const TAUX_TVA = 20;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Récupère les factures fournisseurs avec recherche et filtre.
     */
    public function obtenirToutes(
        ?string $recherche = null,
        ?string $statut = null
    ): array {
        $sql = "
            SELECT
                f.*,
                fr.raison_sociale
            FROM FACTURE_FOURNISSEUR f
            INNER JOIN FOURNISSEUR fr
                ON fr.id_fournisseur = f.id_fournisseur
            WHERE 1 = 1
        ";

        $parametres = [];

        if ($recherche !== null && trim($recherche) !== '') {
            $sql .= "
                AND (
                    f.numero_facture_fournisseur LIKE :recherche_numero
                    OR fr.raison_sociale LIKE :recherche_fournisseur
                    )
            ";

            $valeurRecherche = '%' . trim($recherche) . '%';

            $parametres['recherche_numero'] = $valeurRecherche;
            $parametres['recherche_fournisseur'] = $valeurRecherche;
        }

        if ($statut !== null && $statut !== '') {
            $sql .= " AND f.statut_fournisseur = :statut";
            $parametres['statut'] = $statut;
        }

        $sql .= "
            ORDER BY
                f.date_emission_fournisseur DESC,
                f.id_facture_fournisseur DESC
        ";

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    /**
     * Récupère une facture avec les informations de son fournisseur
     * et de son écriture comptable.
     */
    public function obtenirParId(int $id): ?array
    {
        $requete = $this->pdo->prepare("
            SELECT
                f.*,
                fr.raison_sociale,
                fr.email_fournisseur,
                fr.telephone_fournisseur,
                fr.adresse_fournisseur,
                fr.siret,
                e.numero_piece,
                e.date_ecriture,
                e.libelle_ecriture,
                e.statut_ecriture
            FROM FACTURE_FOURNISSEUR f
            INNER JOIN FOURNISSEUR fr
                ON fr.id_fournisseur = f.id_fournisseur
            INNER JOIN ECRITURE_COMPTABLE e
                ON e.id_ecriture = f.id_ecriture
            WHERE f.id_facture_fournisseur = :id
        ");

        $requete->execute(['id' => $id]);

        $facture = $requete->fetch();

        return $facture ?: null;
    }

    /**
     * Récupère les lignes comptables d'une facture.
     */
    public function obtenirLignesComptables(int $idFacture): array
    {
        $requete = $this->pdo->prepare("
            SELECT
                le.*,
                cc.numero_compte,
                cc.libelle_compte
            FROM FACTURE_FOURNISSEUR f
            INNER JOIN LIGNE_ECRITURE le
                ON le.id_ecriture = f.id_ecriture
            INNER JOIN COMPTE_COMPTABLE cc
                ON cc.id_compte = le.id_compte
            WHERE f.id_facture_fournisseur = :id
            ORDER BY le.ordre_ligne
        ");

        $requete->execute(['id' => $idFacture]);

        return $requete->fetchAll();
    }

    /**
     * Récupère les fournisseurs actifs.
     */
    public function obtenirFournisseursActifs(): array
    {
        $requete = $this->pdo->query("
            SELECT
                id_fournisseur,
                raison_sociale
            FROM FOURNISSEUR
            WHERE actif_fournisseur = 1
            ORDER BY raison_sociale
        ");

        return $requete->fetchAll();
    }

    /**
     * Vérifie si un numéro de facture existe déjà.
     */
    public function numeroExiste(
        string $numero,
        ?int $idExclu = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM FACTURE_FOURNISSEUR
            WHERE numero_facture_fournisseur = :numero
        ";

        $parametres = ['numero' => $numero];

        if ($idExclu !== null) {
            $sql .= " AND id_facture_fournisseur != :id";
            $parametres['id'] = $idExclu;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn() > 0;
    }

    /**
     * Calcule les montants HT, TVA et TTC.
     */
    public function calculerMontants(string $montantHT): array
    {
        $ht = Montant::versCentimes($montantHT, false);

        if ($ht <= 0 || $ht > Montant::MONTANT_MAX_CENTIMES) {
            throw new InvalidArgumentException('Le montant HT est hors limites.');
        }

        $tva = Montant::appliquerPourcentage($ht, self::TAUX_TVA);
        $ttc = Montant::ajouterCentimes($ht, $tva);

        return [
            'ht' => Montant::enDecimal($ht),
            'tva' => Montant::enDecimal($tva),
            'ttc' => Montant::enDecimal($ttc)
        ];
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
            FOR UPDATE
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
     * Crée l'écriture comptable et ses trois lignes.
     */
    private function creerEcriture(
        array $donnees,
        array $montants,
        int $idUtilisateur,
        int $idExercice
    ): int {
        $requete = $this->pdo->prepare("
            SELECT id_journal
            FROM JOURNAL_COMPTABLE
            WHERE code_journal = 'HA'
              AND actif_journal = 1
            LIMIT 1
            FOR UPDATE
        ");

        $requete->execute();

        $idJournal = $requete->fetchColumn();

        if ($idJournal === false) {
            throw new RuntimeException(
                "Le journal des achats HA est introuvable ou inactif."
            );
        }

        $idJournal = (int) $idJournal;

        if (ReglesComptables::numeroPieceExiste(
            $this->pdo,
            $idJournal,
            $donnees['numero']
        )) {
            throw new RuntimeException(
                'Ce numéro de pièce existe déjà dans le journal des achats.'
            );
        }

        $idCompte401 = $this->obtenirCompte('401');
        $idCompte607 = $this->obtenirCompte('607');
        $idCompte44566 = $this->obtenirCompte('44566');

        if (
            !$idCompte401
            || !$idCompte607
            || ($montants['tva'] !== '0.00' && !$idCompte44566)
        ) {
            throw new RuntimeException(
                "Un des comptes comptables nécessaires est absent ou inactif."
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
            'numero' => $donnees['numero'],
            'date' => $donnees['date_emission'],
            'libelle' => 'Facture fournisseur ' . $donnees['numero'],
            'utilisateur' => $idUtilisateur,
            'journal' => $idJournal,
            'exercice' => $idExercice
        ]);

        $idEcriture = (int) $this->pdo->lastInsertId();

        $lignes = [
            [
                'libelle' => 'Achats de marchandises',
                'debit' => $montants['ht'],
                'credit' => 0,
                'compte' => $idCompte607
            ]
        ];

        if ($montants['tva'] !== '0.00') {
            $lignes[] = [
                'libelle' => 'TVA déductible',
                'debit' => $montants['tva'],
                'credit' => 0,
                'compte' => $idCompte44566
            ];
        }

        $lignes[] = [
            'libelle' => 'Dette fournisseur',
            'debit' => 0,
            'credit' => $montants['ttc'],
            'compte' => $idCompte401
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
     * Crée une facture fournisseur et son écriture comptable.
     */
    public function ajouter(array $donnees, int $idUtilisateur): int
    {
        if ($idUtilisateur <= 0) {
            throw new InvalidArgumentException("Utilisateur non valide.");
        }

        $montants = $this->calculerMontants(
            (string) $donnees['montant_ht']
        );

        $this->pdo->beginTransaction();

        try {
            $requeteFournisseur = $this->pdo->prepare("
                SELECT id_fournisseur
                FROM FOURNISSEUR
                WHERE id_fournisseur = :id
                  AND actif_fournisseur = 1
            ");

            $requeteFournisseur->execute([
                'id' => $donnees['id_fournisseur']
            ]);

            if (!$requeteFournisseur->fetch()) {
                throw new RuntimeException(
                    "Le fournisseur sélectionné n'existe pas ou est inactif."
                );
            }

            if ($this->numeroExiste($donnees['numero'])) {
                throw new RuntimeException(
                    "Ce numéro de facture existe déjà."
                );
            }

            $exercice = $this->obtenirExercice(
                $donnees['date_emission']
            );

            if (!$exercice) {
                throw new RuntimeException(
                    "Aucun exercice ouvert ne correspond à la date d'émission."
                );
            }

            if ($donnees['date_echeance'] < $donnees['date_emission']) {
                throw new RuntimeException(
                    "La date d'échéance doit être postérieure ou égale à la date d'émission."
                );
            }

            $idEcriture = $this->creerEcriture(
                $donnees,
                $montants,
                $idUtilisateur,
                (int) $exercice['id_exercice']
            );

            $requete = $this->pdo->prepare("
                INSERT INTO FACTURE_FOURNISSEUR (
                    numero_facture_fournisseur,
                    date_emission_fournisseur,
                    date_echeance_fournisseur,
                    montant_ht_fournisseur,
                    montant_tva_fournisseur,
                    montant_ttc_fournisseur,
                    statut_fournisseur,
                    id_fournisseur,
                    id_ecriture
                ) VALUES (
                    :numero,
                    :date_emission,
                    :date_echeance,
                    :ht,
                    :tva,
                    :ttc,
                    'BROUILLON',
                    :fournisseur,
                    :ecriture
                )
            ");

            $requete->execute([
                'numero' => $donnees['numero'],
                'date_emission' => $donnees['date_emission'],
                'date_echeance' => $donnees['date_echeance'],
                'ht' => $montants['ht'],
                'tva' => $montants['tva'],
                'ttc' => $montants['ttc'],
                'fournisseur' => $donnees['id_fournisseur'],
                'ecriture' => $idEcriture
            ]);

            $idFacture = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();

            return $idFacture;

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Modifie une facture encore en brouillon.
     */
    public function modifier(int $id, array $donnees): bool
    {
        $this->pdo->beginTransaction();

        try {
            $requete = $this->pdo->prepare("
                SELECT
                    f.*,
                    e.id_exercice,
                    e.id_journal,
                    e.statut_ecriture
                FROM FACTURE_FOURNISSEUR f
                INNER JOIN ECRITURE_COMPTABLE e
                    ON e.id_ecriture = f.id_ecriture
                WHERE f.id_facture_fournisseur = :id
                FOR UPDATE
            ");

            $requete->execute(['id' => $id]);

            $facture = $requete->fetch();

            if (
                !$facture
                || $facture['statut_fournisseur'] !== 'BROUILLON'
                || $facture['statut_ecriture'] !== 'BROUILLON'
            ) {
                throw new RuntimeException(
                    "Cette facture ne peut plus être modifiée."
                );
            }

            $montants = $this->calculerMontants(
                (string) $donnees['montant_ht']
            );

            $fournisseur = $this->pdo->prepare("
                SELECT id_fournisseur
                FROM FOURNISSEUR
                WHERE id_fournisseur = :id
                  AND actif_fournisseur = 1
            ");

            $fournisseur->execute([
                'id' => $donnees['id_fournisseur']
            ]);

            if (!$fournisseur->fetch()) {
                throw new RuntimeException(
                    "Le fournisseur sélectionné est introuvable ou inactif."
                );
            }

            if ($this->numeroExiste($donnees['numero'], $id)) {
                throw new RuntimeException(
                    "Ce numéro de facture existe déjà."
                );
            }

            $exercice = $this->obtenirExercice(
                $donnees['date_emission']
            );

            if (!$exercice) {
                throw new RuntimeException(
                    "Aucun exercice ouvert ne correspond à cette date."
                );
            }

            $journal = $this->pdo->prepare("
                SELECT id_journal
                FROM JOURNAL_COMPTABLE
                WHERE id_journal = :id
                  AND actif_journal = 1
                FOR UPDATE
            ");
            $journal->execute(['id' => $facture['id_journal']]);

            if ($journal->fetchColumn() === false) {
                throw new RuntimeException(
                    'Le journal des achats est inactif; la facture ne peut pas être modifiée.'
                );
            }

            if (ReglesComptables::numeroPieceExiste(
                $this->pdo,
                (int) $facture['id_journal'],
                $donnees['numero'],
                (int) $facture['id_ecriture']
            )) {
                throw new RuntimeException(
                    'Ce numéro de pièce existe déjà dans le journal des achats.'
                );
            }

            if ($donnees['date_echeance'] < $donnees['date_emission']) {
                throw new RuntimeException(
                    "La date d'échéance doit être postérieure ou égale à la date d'émission."
                );
            }

            $requete = $this->pdo->prepare("
                UPDATE FACTURE_FOURNISSEUR
                SET
                    numero_facture_fournisseur = :numero,
                    date_emission_fournisseur = :date_emission,
                    date_echeance_fournisseur = :date_echeance,
                    montant_ht_fournisseur = :ht,
                    montant_tva_fournisseur = :tva,
                    montant_ttc_fournisseur = :ttc,
                    id_fournisseur = :fournisseur
                WHERE id_facture_fournisseur = :id
            ");

            $requete->execute([
                'numero' => $donnees['numero'],
                'date_emission' => $donnees['date_emission'],
                'date_echeance' => $donnees['date_echeance'],
                'ht' => $montants['ht'],
                'tva' => $montants['tva'],
                'ttc' => $montants['ttc'],
                'fournisseur' => $donnees['id_fournisseur'],
                'id' => $id
            ]);

            $requete = $this->pdo->prepare("
                UPDATE ECRITURE_COMPTABLE
                SET
                    numero_piece = :numero,
                    date_ecriture = :date,
                    libelle_ecriture = :libelle,
                    id_exercice = :exercice
                WHERE id_ecriture = :ecriture
            ");

            $requete->execute([
                'numero' => $donnees['numero'],
                'date' => $donnees['date_emission'],
                'libelle' => 'Facture fournisseur ' . $donnees['numero'],
                'exercice' => $exercice['id_exercice'],
                'ecriture' => $facture['id_ecriture']
            ]);

            $idCompte401 = $this->obtenirCompte('401');
            $idCompte607 = $this->obtenirCompte('607');
            $idCompte44566 = $this->obtenirCompte('44566');

            if (
                !$idCompte401
                || !$idCompte607
                || ($montants['tva'] !== '0.00' && !$idCompte44566)
            ) {
                throw new RuntimeException(
                    "Un compte comptable nécessaire est absent ou inactif."
                );
            }

            $lignes = [
                [
                    'libelle' => 'Achats de marchandises',
                    'debit' => $montants['ht'],
                    'credit' => '0.00',
                    'compte' => $idCompte607
                ]
            ];

            if ($montants['tva'] !== '0.00') {
                $lignes[] = [
                    'libelle' => 'TVA déductible',
                    'debit' => $montants['tva'],
                    'credit' => '0.00',
                    'compte' => $idCompte44566
                ];
            }

            $lignes[] = [
                'libelle' => 'Dette fournisseur',
                'debit' => '0.00',
                'credit' => $montants['ttc'],
                'compte' => $idCompte401
            ];

            ReglesComptables::mettreAJourLignes(
                $this->pdo,
                (int) $facture['id_ecriture'],
                $lignes
            );

            $this->pdo->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }
}

