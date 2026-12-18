
<?php

class FactureClient
{
    private PDO $pdo;

    private const TAUX_TVA = 20.00;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Récupère les factures clients.
     */
    public function obtenirToutes(?string $recherche = null, ?string $statut = null): array
    {
        $sql = "
            SELECT
                f.*,
                c.nom_client,
                c.prenom_client
            FROM FACTURE_CLIENT f
            INNER JOIN CLIENT c ON c.id_client = f.id_client
            WHERE 1 = 1
        ";

        $parametres = [];

        if ($recherche !== null && trim($recherche) !== '') {
            $sql .= "
                AND (
                    f.numero_facture_client LIKE :recherche
                    OR c.nom_client LIKE :recherche
                    OR c.prenom_client LIKE :recherche
                )
            ";
            $parametres['recherche'] = '%' . trim($recherche) . '%';
        }

        if ($statut !== null && $statut !== '') {
            $sql .= " AND f.statut_client = :statut";
            $parametres['statut'] = $statut;
        }

        $sql .= " ORDER BY f.date_emission_client DESC, f.id_facture_client DESC";

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    /**
     * Récupère une facture avec les informations de son client
     * et de son écriture comptable.
     */
    public function obtenirParId(int $id): ?array
    {
        $requete = $this->pdo->prepare("
            SELECT
                f.*,
                c.nom_client,
                c.prenom_client,
                c.email_client,
                c.telephone_client,
                e.numero_piece,
                e.date_ecriture,
                e.libelle_ecriture,
                e.statut_ecriture
            FROM FACTURE_CLIENT f
            INNER JOIN CLIENT c ON c.id_client = f.id_client
            INNER JOIN ECRITURE_COMPTABLE e ON e.id_ecriture = f.id_ecriture
            WHERE f.id_facture_client = :id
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
            FROM FACTURE_CLIENT f
            INNER JOIN LIGNE_ECRITURE le
                ON le.id_ecriture = f.id_ecriture
            INNER JOIN COMPTE_COMPTABLE cc
                ON cc.id_compte = le.id_compte
            WHERE f.id_facture_client = :id
            ORDER BY le.ordre_ligne
        ");

        $requete->execute(['id' => $idFacture]);

        return $requete->fetchAll();
    }

    /**
     * Récupère les clients actifs.
     */
    public function obtenirClientsActifs(): array
    {
        $requete = $this->pdo->query("
            SELECT id_client, nom_client, prenom_client
            FROM CLIENT
            WHERE actif_client = 1
            ORDER BY nom_client, prenom_client
        ");

        return $requete->fetchAll();
    }

    /**
     * Vérifie si un numéro de facture existe déjà.
     */
    public function numeroExiste(string $numero, ?int $idExclu = null): bool
    {
        $sql = "
            SELECT COUNT(*)
            FROM FACTURE_CLIENT
            WHERE numero_facture_client = :numero
        ";

        $parametres = ['numero' => $numero];

        if ($idExclu !== null) {
            $sql .= " AND id_facture_client != :id";
            $parametres['id'] = $idExclu;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn() > 0;
    }

    /**
     * Calcule les montants d'une facture.
     */
    public function calculerMontants(float $montantHT): array
    {
        $ht = (int) round($montantHT * 100);
        $tva = (int) round($ht * self::TAUX_TVA / 100);
        $ttc = $ht + $tva;

        return [
            'ht' => $ht / 100,
            'tva' => $tva / 100,
            'ttc' => $ttc / 100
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
     * Crée l'écriture comptable et ses trois lignes.
     */
    private function creerEcriture(
        array $donnees,
        array $montants,
        int $idUtilisateur,
        int $idExercice
    ): int {
        $idCompte411 = $this->obtenirCompte('411');
        $idCompte707 = $this->obtenirCompte('707');
        $idCompte44571 = $this->obtenirCompte('44571');

        if (!$idCompte411 || !$idCompte707 || !$idCompte44571) {
            throw new RuntimeException("Un des comptes comptables nécessaires est absent ou inactif.");
        }

        $requete = $this->pdo->prepare("
            SELECT id_journal
            FROM JOURNAL_COMPTABLE
            WHERE code_journal = 'VE'
              AND actif_journal = 1
            LIMIT 1
        ");

        $requete->execute();
        $idJournal = $requete->fetchColumn();

        if ($idJournal === false) {
            throw new RuntimeException("Le journal des ventes VE est introuvable ou inactif.");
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
            'libelle' => 'Facture client ' . $donnees['numero'],
            'utilisateur' => $idUtilisateur,
            'journal' => $idJournal,
            'exercice' => $idExercice
        ]);

        $idEcriture = (int) $this->pdo->lastInsertId();

        $lignes = [
            [
                'libelle' => 'Créance client',
                'debit' => $montants['ttc'],
                'credit' => 0,
                'compte' => $idCompte411
            ],
            [
                'libelle' => 'Vente de marchandises',
                'debit' => 0,
                'credit' => $montants['ht'],
                'compte' => $idCompte707
            ],
            [
                'libelle' => 'TVA collectée',
                'debit' => 0,
                'credit' => $montants['tva'],
                'compte' => $idCompte44571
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
     * Crée une facture et son écriture comptable.
     */
    public function ajouter(array $donnees, int $idUtilisateur): int
    {
        if ($idUtilisateur <= 0) {
            throw new InvalidArgumentException("Utilisateur non valide.");
        }

        $montants = $this->calculerMontants((float) $donnees['montant_ht']);

        $this->pdo->beginTransaction();

        try {
            $requeteClient = $this->pdo->prepare("
                SELECT id_client
                FROM CLIENT
                WHERE id_client = :id
                  AND actif_client = 1
            ");

            $requeteClient->execute(['id' => $donnees['id_client']]);

            if (!$requeteClient->fetch()) {
                throw new RuntimeException("Le client sélectionné n'existe pas ou est inactif.");
            }

            if ($this->numeroExiste($donnees['numero'])) {
                throw new RuntimeException("Ce numéro de facture existe déjà.");
            }

            $exercice = $this->obtenirExercice($donnees['date_emission']);

            if (!$exercice) {
                throw new RuntimeException("Aucun exercice ouvert ne correspond à la date d'émission.");
            }

            if ($donnees['date_echeance'] < $donnees['date_emission']) {
                throw new RuntimeException("La date d'échéance doit être postérieure ou égale à la date d'émission.");
            }

            $idEcriture = $this->creerEcriture(
                $donnees,
                $montants,
                $idUtilisateur,
                (int) $exercice['id_exercice']
            );

            $requete = $this->pdo->prepare("
                INSERT INTO FACTURE_CLIENT (
                    numero_facture_client,
                    date_emission_client,
                    date_echeance_client,
                    montant_ht_client,
                    montant_tva_client,
                    montant_ttc_client,
                    statut_client,
                    id_client,
                    id_ecriture
                ) VALUES (
                    :numero,
                    :date_emission,
                    :date_echeance,
                    :ht,
                    :tva,
                    :ttc,
                    'BROUILLON',
                    :client,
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
                'client' => $donnees['id_client'],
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
                SELECT f.*, e.id_exercice
                FROM FACTURE_CLIENT f
                INNER JOIN ECRITURE_COMPTABLE e
                    ON e.id_ecriture = f.id_ecriture
                WHERE f.id_facture_client = :id
                FOR UPDATE
            ");

            $requete->execute(['id' => $id]);
            $facture = $requete->fetch();

            if (!$facture || $facture['statut_client'] !== 'BROUILLON'
                || $facture['statut_ecriture'] !== 'BROUILLON') {
                throw new RuntimeException("Cette facture ne peut plus être modifiée.");
            }

            $montants = $this->calculerMontants((float) $donnees['montant_ht']);

            $client = $this->pdo->prepare("
                SELECT id_client
                FROM CLIENT
                WHERE id_client = :id
                  AND actif_client = 1
            ");

            $client->execute(['id' => $donnees['id_client']]);

            if (!$client->fetch()) {
                throw new RuntimeException("Le client sélectionné est introuvable ou inactif.");
            }

            if ($this->numeroExiste($donnees['numero'], $id)) {
                throw new RuntimeException("Ce numéro de facture existe déjà.");
            }

            $exercice = $this->obtenirExercice($donnees['date_emission']);

            if (!$exercice) {
                throw new RuntimeException("Aucun exercice ouvert ne correspond à cette date.");
            }

            if ($donnees['date_echeance'] < $donnees['date_emission']) {
                throw new RuntimeException("La date d'échéance doit être postérieure ou égale à la date d'émission.");
            }

            $requete = $this->pdo->prepare("
                UPDATE FACTURE_CLIENT
                SET numero_facture_client = :numero,
                    date_emission_client = :date_emission,
                    date_echeance_client = :date_echeance,
                    montant_ht_client = :ht,
                    montant_tva_client = :tva,
                    montant_ttc_client = :ttc,
                    id_client = :client
                WHERE id_facture_client = :id
            ");

            $requete->execute([
                'numero' => $donnees['numero'],
                'date_emission' => $donnees['date_emission'],
                'date_echeance' => $donnees['date_echeance'],
                'ht' => $montants['ht'],
                'tva' => $montants['tva'],
                'ttc' => $montants['ttc'],
                'client' => $donnees['id_client'],
                'id' => $id
            ]);

            $requete = $this->pdo->prepare("
                UPDATE ECRITURE_COMPTABLE
                SET numero_piece = :numero,
                    date_ecriture = :date,
                    libelle_ecriture = :libelle,
                    id_exercice = :exercice
                WHERE id_ecriture = :ecriture
            ");

            $requete->execute([
                'numero' => $donnees['numero'],
                'date' => $donnees['date_emission'],
                'libelle' => 'Facture client ' . $donnees['numero'],
                'exercice' => $exercice['id_exercice'],
                'ecriture' => $facture['id_ecriture']
            ]);

            $idCompte411 = $this->obtenirCompte('411');
            $idCompte707 = $this->obtenirCompte('707');
            $idCompte44571 = $this->obtenirCompte('44571');

            if (!$idCompte411 || !$idCompte707 || !$idCompte44571) {
                throw new RuntimeException("Un compte comptable nécessaire est absent ou inactif.");
            }

            $lignes = [
                [$montants['ttc'], 0, $idCompte411],
                [0, $montants['ht'], $idCompte707],
                [0, $montants['tva'], $idCompte44571]
            ];

            $updateLigne = $this->pdo->prepare("
                UPDATE LIGNE_ECRITURE
                SET montant_debit = :debit,
                    montant_credit = :credit,
                    id_compte = :compte
                WHERE id_ecriture = :ecriture
                  AND ordre_ligne = :ordre
            ");

            foreach ($lignes as $index => $ligne) {
                $updateLigne->execute([
                    'debit' => $ligne[0],
                    'credit' => $ligne[1],
                    'compte' => $ligne[2],
                    'ecriture' => $facture['id_ecriture'],
                    'ordre' => $index + 1
                ]);

                if ($updateLigne->rowCount() === 0) {
                    $verification = $this->pdo->prepare("
                        SELECT id_ligne
                        FROM LIGNE_ECRITURE
                        WHERE id_ecriture = :ecriture
                          AND ordre_ligne = :ordre
                    ");
                    $verification->execute([
                        'ecriture' => $facture['id_ecriture'],
                        'ordre' => $index + 1
                    ]);

                    if (!$verification->fetch()) {
                        throw new RuntimeException("Une ligne comptable est manquante.");
                    }
                }
            }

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
