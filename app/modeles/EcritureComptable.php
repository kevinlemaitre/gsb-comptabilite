
<?php

require_once __DIR__ . '/Montant.php';
require_once __DIR__ . '/ReglesComptables.php';
require_once __DIR__ . '/HistoriqueAudit.php';

class EcritureComptable
{
    private const PREFIXE_CONTREPASSATION = 'CONTREPASSATION ECRITURE #';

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
            FROM ecriture_comptable e
            INNER JOIN journal_comptable j
                ON e.id_journal = j.id_journal
            INNER JOIN exercice_comptable ex
                ON e.id_exercice = ex.id_exercice
            LEFT JOIN utilisateur u
                ON e.id_utilisateur = u.id_utilisateur
            LEFT JOIN ligne_ecriture le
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
            FROM ecriture_comptable e
            INNER JOIN journal_comptable j
                ON e.id_journal = j.id_journal
            INNER JOIN exercice_comptable ex
                ON e.id_exercice = ex.id_exercice
            LEFT JOIN utilisateur u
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
            FROM ligne_ecriture le
            INNER JOIN compte_comptable cc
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
        FROM ecriture_comptable e
        INNER JOIN journal_comptable j
            ON e.id_journal = j.id_journal
        INNER JOIN ligne_ecriture le
            ON e.id_ecriture = le.id_ecriture
        INNER JOIN compte_comptable cc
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
            FROM ligne_ecriture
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
        try {
            $requete = $this->pdo->prepare("
                SELECT montant_debit AS debit, montant_credit AS credit
                FROM ligne_ecriture
                WHERE id_ecriture = :id
                ORDER BY ordre_ligne, id_ligne
            ");
            $requete->execute(['id' => $idEcriture]);
            ReglesComptables::validerLignes($requete->fetchAll(PDO::FETCH_ASSOC));

            return true;
        } catch (Throwable $exception) {
            return false;
        }
}

public function valider(int $idEcriture): array
{
    try {
        $this->pdo->beginTransaction();

        $requete = $this->pdo->prepare("
            SELECT id_journal, id_exercice, libelle_ecriture
            FROM ecriture_comptable
            WHERE id_ecriture = :id
        ");
        $requete->execute(['id' => $idEcriture]);
        $metadata = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$metadata) {
            throw new DomainException("Écriture comptable introuvable.");
        }

        $this->verrouillerEntiteSource($idEcriture);
        $idSourceContrepassation = $this->obtenirIdSourceContrepassation(
            (string) $metadata['libelle_ecriture']
        );

        if ($idSourceContrepassation !== null) {
            $this->verrouillerEntiteSource($idSourceContrepassation);
        }

        $requete = $this->pdo->prepare("
            SELECT date_debut, date_fin, statut_exercice
            FROM exercice_comptable
            WHERE id_exercice = :id
            FOR UPDATE
        ");
        $requete->execute(['id' => $metadata['id_exercice']]);
        $exercice = $requete->fetch(PDO::FETCH_ASSOC);

        $requete = $this->pdo->prepare("
            SELECT actif_journal
            FROM journal_comptable
            WHERE id_journal = :id
            FOR UPDATE
        ");
        $requete->execute(['id' => $metadata['id_journal']]);
        $journal = $requete->fetch(PDO::FETCH_ASSOC);

        $requete = $this->pdo->prepare("
            SELECT
                e.id_ecriture,
                    e.numero_piece,
                e.date_ecriture,
                e.statut_ecriture,
                    e.id_journal,
                    e.id_exercice
            FROM ecriture_comptable e
            WHERE e.id_ecriture = :id
            FOR UPDATE
        ");

        $requete->execute(['id' => $idEcriture]);
        $ecriture = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$ecriture || !$exercice || !$journal) {
            throw new DomainException("Écriture comptable introuvable.");
        }

        if (
            (int) $ecriture['id_journal'] !== (int) $metadata['id_journal']
            || (int) $ecriture['id_exercice'] !== (int) $metadata['id_exercice']
        ) {
            throw new DomainException(
                    'Le journal ou l’exercice de l’écriture a changé pendant sa validation.'
            );
        }

        $ecriture['actif_journal'] = $journal['actif_journal'];
        $ecriture['date_debut'] = $exercice['date_debut'];
        $ecriture['date_fin'] = $exercice['date_fin'];
        $ecriture['statut_exercice'] = $exercice['statut_exercice'];

        if ($ecriture['statut_ecriture'] !== 'BROUILLON') {
            throw new DomainException(
                "Seules les écritures en brouillon peuvent être validées."
            );
        }

        if ((int) $ecriture['actif_journal'] !== 1) {
            throw new DomainException("Le journal comptable est inactif.");
        }

        if ($ecriture['statut_exercice'] !== 'OUVERT') {
            throw new DomainException("L'exercice comptable n'est pas ouvert.");
        }

        if (
            $ecriture['date_ecriture'] < $ecriture['date_debut']
            || $ecriture['date_ecriture'] > $ecriture['date_fin']
        ) {
            throw new DomainException(
                "La date de l'écriture ne correspond pas à l'exercice comptable."
            );
        }

        if (
            trim((string) $ecriture['numero_piece']) === ''
            || ReglesComptables::numeroPieceExiste(
                $this->pdo,
                (int) $ecriture['id_journal'],
                (string) $ecriture['numero_piece'],
                $idEcriture
            )
        ) {
            throw new DomainException(
                'Le numéro de pièce est vide ou déjà utilisé dans ce journal.'
            );
        }

        $requete = $this->pdo->prepare("
            SELECT
                le.montant_debit AS debit,
                le.montant_credit AS credit,
                cc.actif_compte
            FROM ligne_ecriture le
            LEFT JOIN compte_comptable cc
                ON le.id_compte = cc.id_compte
            WHERE le.id_ecriture = :id
            ORDER BY le.ordre_ligne, le.id_ligne
            FOR UPDATE
        ");

        $requete->execute(['id' => $idEcriture]);
        $lignes = $requete->fetchAll(PDO::FETCH_ASSOC);
        ReglesComptables::validerLignes($lignes);

        foreach ($lignes as $ligne) {
            if ((int) $ligne['actif_compte'] !== 1) {
                throw new DomainException(
                    "Un ou plusieurs comptes comptables sont absents ou inactifs."
                );
            }
        }

        if ($idSourceContrepassation !== null) {
            $this->verifierSourceContrepassation(
                $idSourceContrepassation,
                $idEcriture
            );
        }

        $requete = $this->pdo->prepare("
            UPDATE ecriture_comptable
            SET statut_ecriture = 'VALIDE'
            WHERE id_ecriture = :id
              AND statut_ecriture = 'BROUILLON'
        ");

        $requete->execute(['id' => $idEcriture]);

        if ($requete->rowCount() !== 1) {
            throw new DomainException(
                "La validation de l'écriture a échoué."
            );
        }

        if ($idSourceContrepassation !== null) {
            $this->appliquerContrepassation($idSourceContrepassation);
        } else {
            $this->mettreAJourStatutFactureLiee($idEcriture);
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

public function contrepasser(
    int $idEcriture,
    int $idUtilisateur,
    string $date
): int {
    if ($idEcriture <= 0 || $idUtilisateur <= 0) {
        throw new InvalidArgumentException('L’écriture ou l’utilisateur est invalide.');
    }

    $dateObjet = DateTime::createFromFormat('!Y-m-d', $date);

    if (!$dateObjet || $dateObjet->format('Y-m-d') !== $date) {
        throw new InvalidArgumentException('La date de contrepassation est invalide.');
    }

    $this->pdo->beginTransaction();

    try {
        $this->verrouillerEntiteSource($idEcriture);

        $requete = $this->pdo->prepare("
            SELECT id_exercice
            FROM exercice_comptable
            WHERE statut_exercice = 'OUVERT'
              AND :date BETWEEN date_debut AND date_fin
            LIMIT 1
            FOR UPDATE
        ");
        $requete->execute(['date' => $date]);
        $idExercice = $requete->fetchColumn();

        if ($idExercice === false) {
            throw new DomainException(
                'Aucun exercice ouvert ne correspond à la date de contrepassation.'
            );
        }

        $requete = $this->pdo->prepare("
            SELECT
                e.*,
                j.actif_journal
            FROM ecriture_comptable e
            INNER JOIN journal_comptable j
                ON j.id_journal = e.id_journal
            WHERE e.id_ecriture = :id
            FOR UPDATE
        ");
        $requete->execute(['id' => $idEcriture]);
        $source = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$source || $source['statut_ecriture'] !== 'VALIDE') {
            throw new DomainException(
                'Seule une écriture validée peut être contrepassée.'
            );
        }

        if (
            $this->obtenirIdSourceContrepassation(
                (string) $source['libelle_ecriture']
            ) !== null
        ) {
            throw new DomainException(
                'Une contrepassation ne peut pas être contrepassée par cette procédure.'
            );
        }

        if ((int) $source['actif_journal'] !== 1) {
            throw new DomainException(
                'Le journal d’origine est inactif; réactivez-le avant la contrepassation.'
            );
        }

        $this->verifierAucuneContrepassationExistante($idEcriture);
        $this->verifierContrepassationFacture($idEcriture);

        $requete = $this->pdo->prepare("
            SELECT
                le.libelle_ligne,
                le.montant_debit,
                le.montant_credit,
                le.ordre_ligne,
                le.id_compte
            FROM ligne_ecriture le
            WHERE le.id_ecriture = :id
            ORDER BY le.ordre_ligne, le.id_ligne
            FOR UPDATE
        ");
        $requete->execute(['id' => $idEcriture]);
        $lignesSource = $requete->fetchAll(PDO::FETCH_ASSOC);
        ReglesComptables::validerLignes($lignesSource);

        $numero = ReglesComptables::prochainNumeroPiece(
            $this->pdo,
            (int) $source['id_journal'],
            'CT-' . $dateObjet->format('Y')
        );

        if (ReglesComptables::numeroPieceExiste(
            $this->pdo,
            (int) $source['id_journal'],
            $numero
        )) {
            throw new DomainException(
                'Le numéro de pièce de contrepassation est déjà utilisé.'
            );
        }

        $requete = $this->pdo->prepare("
            INSERT INTO ecriture_comptable (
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
            'libelle' => self::PREFIXE_CONTREPASSATION . $idEcriture,
            'utilisateur' => $idUtilisateur,
            'journal' => $source['id_journal'],
            'exercice' => $idExercice
        ]);
        $idContrepassation = (int) $this->pdo->lastInsertId();

        $lignesInversees = [];

        foreach ($lignesSource as $index => $ligne) {
            $lignesInversees[] = [
                'libelle_ligne' => $ligne['libelle_ligne'],
                'debit' => (string) $ligne['montant_credit'],
                'credit' => (string) $ligne['montant_debit'],
                'ordre_ligne' => $index + 1,
                'id_compte' => $ligne['id_compte']
            ];
        }

        ReglesComptables::validerLignes($lignesInversees);

        $requeteLigne = $this->pdo->prepare("
            INSERT INTO ligne_ecriture (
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

        foreach ($lignesInversees as $ligne) {
            $requeteLigne->execute([
                'libelle' => $ligne['libelle_ligne'],
                'debit' => $ligne['debit'],
                'credit' => $ligne['credit'],
                'ordre' => $ligne['ordre_ligne'],
                'ecriture' => $idContrepassation,
                'compte' => $ligne['id_compte']
            ]);
        }

        $audit = new HistoriqueAudit($this->pdo);

        if (!$audit->enregistrer(
            'CONTREPASSATION',
            'Création de la contrepassation de l’écriture ' . $idEcriture,
            'ECRITURE_COMPTABLE',
            $idContrepassation,
            null,
            [
                'id_ecriture_origine' => $idEcriture,
                'numero_piece' => $numero,
                'date_ecriture' => $date,
                'statut' => 'BROUILLON'
            ]
        )) {
            throw new RuntimeException(
                'La trace d’audit de la contrepassation n’a pas pu être enregistrée.'
            );
        }

        $this->pdo->commit();

        return $idContrepassation;
    } catch (Throwable $exception) {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        throw $exception;
    }
}

private function obtenirIdSourceContrepassation(string $libelle): ?int
{
    $prefixe = self::PREFIXE_CONTREPASSATION;

    if (!preg_match('/^' . preg_quote($prefixe, '/') . '([1-9][0-9]*)$/D', $libelle, $parties)) {
        return null;
    }

    return (int) $parties[1];
}

private function verifierAucuneContrepassationExistante(int $idEcriture): void
{
    $requete = $this->pdo->prepare("
        SELECT COUNT(*)
        FROM ecriture_comptable
        WHERE libelle_ecriture = :libelle
    ");
    $requete->execute([
        'libelle' => self::PREFIXE_CONTREPASSATION . $idEcriture
    ]);

    if ((int) $requete->fetchColumn() > 0) {
        throw new DomainException(
            'Une contrepassation existe déjà pour cette écriture.'
        );
    }
}

private function verifierSourceContrepassation(
    int $idSource,
    int $idContrepassation
): void {
    $requete = $this->pdo->prepare("
        SELECT statut_ecriture, libelle_ecriture
        FROM ecriture_comptable
        WHERE id_ecriture = :id
        FOR UPDATE
    ");
    $requete->execute(['id' => $idSource]);
    $source = $requete->fetch(PDO::FETCH_ASSOC);

    if (!$source || $source['statut_ecriture'] !== 'VALIDE') {
        throw new DomainException(
            'L’écriture d’origine de cette contrepassation n’est plus valide.'
        );
    }

    if ($this->obtenirIdSourceContrepassation((string) $source['libelle_ecriture']) !== null) {
        throw new DomainException(
            'La contrepassation d’une contrepassation n’est pas autorisée.'
        );
    }

    $requete = $this->pdo->prepare("
        SELECT COUNT(*)
        FROM ecriture_comptable
        WHERE libelle_ecriture = :libelle
          AND id_ecriture != :id
    ");
    $requete->execute([
        'libelle' => self::PREFIXE_CONTREPASSATION . $idSource,
        'id' => $idContrepassation
    ]);

    if ((int) $requete->fetchColumn() > 0) {
        throw new DomainException(
            'Une contrepassation existe déjà pour cette écriture.'
        );
    }
}

private function verrouillerEntiteSource(int $idEcriture): void
{
    foreach (['FACTURE_CLIENT', 'FACTURE_FOURNISSEUR'] as $table) {
        $requete = $this->pdo->prepare(
            "SELECT id_ecriture FROM {$table} WHERE id_ecriture = :id FOR UPDATE"
        );
        $requete->execute(['id' => $idEcriture]);
    }

    foreach ([
        [
            'table' => 'PAIEMENT_CLIENT',
            'facture' => 'FACTURE_CLIENT',
            'id_facture' => 'id_facture_client'
        ],
        [
            'table' => 'PAIEMENT_FOURNISSEUR',
            'facture' => 'FACTURE_FOURNISSEUR',
            'id_facture' => 'id_facture_fournisseur'
        ]
    ] as $definition) {
        $requete = $this->pdo->prepare(
            "SELECT * FROM {$definition['table']} "
            . "WHERE id_ecriture = :id FOR UPDATE"
        );
        $requete->execute(['id' => $idEcriture]);
        $paiement = $requete->fetch(PDO::FETCH_ASSOC);

        if ($paiement) {
            $requeteFacture = $this->pdo->prepare(
                "SELECT id_ecriture FROM {$definition['facture']} "
                . "WHERE {$definition['id_facture']} = :id FOR UPDATE"
            );
            $requeteFacture->execute([
                'id' => $paiement[$definition['id_facture']]
            ]);
            $requeteFacture->fetchColumn();
        }
    }
}

private function verifierContrepassationFacture(int $idEcriture): void
{
    foreach ([
        [
            'table' => 'facture_client',
            'statut' => 'statut_client',
            'paiements' => 'PAIEMENT_CLIENT',
            'id_facture' => 'id_facture_client'
        ],
        [
            'table' => 'facture_fournisseur',
            'statut' => 'statut_fournisseur',
            'paiements' => 'PAIEMENT_FOURNISSEUR',
            'id_facture' => 'id_facture_fournisseur'
        ]
    ] as $definition) {
        $requete = $this->pdo->prepare("
            SELECT {$definition['id_facture']} AS id_facture,
                   {$definition['statut']} AS statut
            FROM {$definition['table']}
            WHERE id_ecriture = :id
            FOR UPDATE
        ");
        $requete->execute(['id' => $idEcriture]);
        $facture = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$facture) {
            continue;
        }

        if ($facture['statut'] === 'ANNULEE') {
            throw new DomainException('Cette facture est déjà annulée.');
        }

        $requete = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM {$definition['paiements']} p
            INNER JOIN ecriture_comptable pe
                ON pe.id_ecriture = p.id_ecriture
            WHERE p.{$definition['id_facture']} = :id
              AND NOT EXISTS (
                  SELECT 1
                  FROM ecriture_comptable r
                  WHERE r.libelle_ecriture =
                      CONCAT(:prefixe, pe.id_ecriture)
                    AND r.statut_ecriture = 'VALIDE'
              )
        ");
        $requete->execute([
            'id' => $facture['id_facture'],
            'prefixe' => self::PREFIXE_CONTREPASSATION
        ]);

        if ((int) $requete->fetchColumn() > 0) {
            throw new DomainException(
                'Contrepassez d’abord tous les paiements actifs liés à cette facture.'
            );
        }

        return;
    }
}

private function mettreAJourStatutFactureLiee(int $idEcriture): void
{
    foreach ([
        ['table' => 'facture_client', 'statut' => 'statut_client'],
        ['table' => 'facture_fournisseur', 'statut' => 'statut_fournisseur']
    ] as $definition) {
        $requete = $this->pdo->prepare("
            UPDATE {$definition['table']}
            SET {$definition['statut']} = 'EN_ATTENTE'
            WHERE id_ecriture = :id
              AND {$definition['statut']} = 'BROUILLON'
        ");
        $requete->execute(['id' => $idEcriture]);

        if ($requete->rowCount() === 1) {
            return;
        }
    }

    foreach ([
        [
            'table' => 'paiement_client',
            'id_facture' => 'id_facture_client',
            'facture_table' => 'facture_client',
            'statut' => 'statut_client',
            'montant_facture' => 'montant_ttc_client',
            'montant_paiement' => 'montant_paiement_client'
        ],
        [
            'table' => 'paiement_fournisseur',
            'id_facture' => 'id_facture_fournisseur',
            'facture_table' => 'facture_fournisseur',
            'statut' => 'statut_fournisseur',
            'montant_facture' => 'montant_ttc_fournisseur',
            'montant_paiement' => 'montant_paiement_fournisseur'
        ]
    ] as $definition) {
        $requete = $this->pdo->prepare("
            SELECT {$definition['id_facture']} AS id_facture
            FROM {$definition['table']}
            WHERE id_ecriture = :id
            FOR UPDATE
        ");
        $requete->execute(['id' => $idEcriture]);
        $idFacture = $requete->fetchColumn();

        if ($idFacture !== false) {
            $this->recalculerStatutFacture($definition, (int) $idFacture);
            return;
        }
    }
}

private function appliquerContrepassation(int $idSource): void
{
    foreach ([
        [
            'facture' => 'facture_client',
            'statut' => 'statut_client',
            'paiement' => 'paiement_client',
            'id_facture' => 'id_facture_client',
            'montant_facture' => 'montant_ttc_client',
            'montant_paiement' => 'montant_paiement_client'
        ],
        [
            'facture' => 'facture_fournisseur',
            'statut' => 'statut_fournisseur',
            'paiement' => 'paiement_fournisseur',
            'id_facture' => 'id_facture_fournisseur',
            'montant_facture' => 'montant_ttc_fournisseur',
            'montant_paiement' => 'montant_paiement_fournisseur'
        ]
    ] as $definition) {
        $requete = $this->pdo->prepare("
            SELECT {$definition['id_facture']}
            FROM {$definition['paiement']}
            WHERE id_ecriture = :id
        ");
        $requete->execute(['id' => $idSource]);
        $idFacturePaiement = $requete->fetchColumn();

        if ($idFacturePaiement !== false) {
            $this->recalculerStatutFacture(
                [
                    'table' => $definition['paiement'],
                    'id_facture' => $definition['id_facture'],
                    'facture_table' => $definition['facture'],
                    'statut' => $definition['statut'],
                    'montant_facture' => $definition['montant_facture'],
                    'montant_paiement' => $definition['montant_paiement']
                ],
                (int) $idFacturePaiement
            );
            return;
        }

        $requete = $this->pdo->prepare("
            SELECT id_ecriture
            FROM {$definition['facture']}
            WHERE id_ecriture = :id
            FOR UPDATE
        ");
        $requete->execute(['id' => $idSource]);

        if ($requete->fetchColumn() !== false) {
            $this->verifierContrepassationFacture($idSource);
            $requete = $this->pdo->prepare("
                UPDATE {$definition['facture']}
                SET {$definition['statut']} = 'ANNULEE'
                WHERE id_ecriture = :id
            ");
            $requete->execute(['id' => $idSource]);
            return;
        }
    }
}

private function recalculerStatutFacture(array $definition, int $idFacture): void
{
    $requete = $this->pdo->prepare("
        SELECT {$definition['montant_facture']} AS montant_facture
        FROM {$definition['facture_table']}
        WHERE {$definition['id_facture']} = :id
        FOR UPDATE
    ");
    $requete->execute(['id' => $idFacture]);
    $facture = $requete->fetch(PDO::FETCH_ASSOC);

    if (!$facture) {
        throw new DomainException('La facture liée au paiement est introuvable.');
    }

    $requete = $this->pdo->prepare("
        SELECT
            COALESCE(SUM(p.{$definition['montant_paiement']}), 0) AS montant_paye,
            COALESCE(SUM(CASE WHEN pe.statut_ecriture <> 'VALIDE' THEN 1 ELSE 0 END), 0)
                AS paiements_en_attente
        FROM {$definition['table']} p
        INNER JOIN ecriture_comptable pe
            ON pe.id_ecriture = p.id_ecriture
        WHERE p.{$definition['id_facture']} = :id
          AND NOT EXISTS (
              SELECT 1
              FROM ecriture_comptable r
              WHERE r.libelle_ecriture =
                  CONCAT(:prefixe, pe.id_ecriture)
                AND r.statut_ecriture = 'VALIDE'
          )
    ");
    $requete->execute([
        'id' => $idFacture,
        'prefixe' => self::PREFIXE_CONTREPASSATION
    ]);
    $resume = $requete->fetch(PDO::FETCH_ASSOC);
    $montantPaye = Montant::versCentimes((string) $resume['montant_paye']);
    $montantFacture = Montant::versCentimes(
        (string) $facture['montant_facture']
    );

    if ($montantPaye > $montantFacture) {
        throw new DomainException(
            'Le total des paiements dépasse le montant de la facture.'
        );
    }

    $statut = (
        $montantPaye === $montantFacture
        && (int) $resume['paiements_en_attente'] === 0
    ) ? 'PAYEE' : 'EN_ATTENTE';

    $requete = $this->pdo->prepare("
        UPDATE {$definition['facture_table']}
        SET {$definition['statut']} = :statut
        WHERE {$definition['id_facture']} = :id
    ");
    $requete->execute([
        'statut' => $statut,
        'id' => $idFacture
    ]);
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
        FROM ligne_ecriture le
        INNER JOIN ecriture_comptable e
            ON le.id_ecriture = e.id_ecriture
        INNER JOIN journal_comptable j
            ON e.id_journal = j.id_journal
        INNER JOIN compte_comptable cc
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
        FROM compte_comptable cc
        INNER JOIN ligne_ecriture le
            ON cc.id_compte = le.id_compte
        INNER JOIN ecriture_comptable    e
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



public function obtenirIndicateursTableauBord(?int $idExercice = null): array
{
    $sql = "
        SELECT
            SUM(CASE
                WHEN cc.numero_compte LIKE '707%'
                THEN le.montant_credit - le.montant_debit
                ELSE 0
            END) AS chiffre_affaires,

            SUM(CASE
                WHEN cc.numero_compte LIKE '607%'
                THEN le.montant_debit - le.montant_credit
                ELSE 0
            END) AS total_achats,

            SUM(CASE
                WHEN cc.numero_compte LIKE '512%'
                THEN le.montant_debit - le.montant_credit
                ELSE 0
            END) AS tresorerie,

            SUM(CASE
                WHEN cc.numero_compte LIKE '411%'
                THEN le.montant_debit - le.montant_credit
                ELSE 0
            END) AS creances_clients,

            SUM(CASE
                WHEN cc.numero_compte LIKE '401%'
                THEN le.montant_credit - le.montant_debit
                ELSE 0
            END) AS dettes_fournisseurs

        FROM ligne_ecriture le
        INNER JOIN ecriture_comptable e
            ON le.id_ecriture = e.id_ecriture
        INNER JOIN compte_comptable  cc
            ON le.id_compte = cc.id_compte

        WHERE e.statut_ecriture = 'VALIDE'
    ";

    if ($idExercice !== null) {
        $sql .= " AND e.id_exercice = :id_exercice";
    }

    $requete = $this->pdo->prepare($sql);

    if ($idExercice !== null) {
        $requete->execute([
            'id_exercice' => $idExercice
        ]);
    } else {
        $requete->execute();
    }

    $resultat = $requete->fetch(PDO::FETCH_ASSOC);

    return [
        'chiffre_affaires' => (string) ($resultat['chiffre_affaires'] ?? '0.00'),
        'total_achats' => (string) ($resultat['total_achats'] ?? '0.00'),
        'tresorerie' => (string) ($resultat['tresorerie'] ?? '0.00'),
        'creances_clients' => (string) ($resultat['creances_clients'] ?? '0.00'),
        'dettes_fournisseurs' => (string) ($resultat['dettes_fournisseurs'] ?? '0.00')
    ];
}


public function obtenirIndicateursFactures(?int $idExercice = null): array
{
    // Factures clients
    $sqlClients = "
        SELECT
            COUNT(*) AS nombre_impayees,
            COALESCE(SUM(
                fc.montant_ttc_client - COALESCE(p.total_paye, 0)
            ), 0) AS reste_total
        FROM facture_client fc
        INNER JOIN ecriture_comptable e
            ON fc.id_ecriture = e.id_ecriture
        LEFT JOIN (
            SELECT
                p.id_facture_client,
                SUM(p.montant_paiement_client) AS total_paye
            FROM paiement_client p
            INNER JOIN ecriture_comptable pe
                ON pe.id_ecriture = p.id_ecriture
            WHERE NOT EXISTS (
                SELECT 1
                FROM ecriture_comptable r
                WHERE r.libelle_ecriture =
                    CONCAT('CONTREPASSATION ECRITURE #', pe.id_ecriture)
                  AND r.statut_ecriture = 'VALIDE'
            )
            GROUP BY p.id_facture_client
        ) p ON fc.id_facture_client = p.id_facture_client
        WHERE e.statut_ecriture = 'VALIDE'
        AND fc.statut_client <> 'ANNULEE'
        AND fc.montant_ttc_client > COALESCE(p.total_paye, 0)
    ";

    if ($idExercice !== null) {
        $sqlClients .= " AND e.id_exercice = :id_exercice";
    }

    $requete = $this->pdo->prepare($sqlClients);

    $requete->execute(
        $idExercice !== null
            ? ['id_exercice' => $idExercice]
            : []
    );

    $clients = $requete->fetch(PDO::FETCH_ASSOC);


    // Factures fournisseurs
    $sqlFournisseurs = "
        SELECT
            COUNT(*) AS nombre_impayees,
            COALESCE(SUM(
                ff.montant_ttc_fournisseur - COALESCE(p.total_paye, 0)
            ), 0) AS reste_total
        FROM facture_fournisseur ff
        INNER JOIN ecriture_comptable e
            ON ff.id_ecriture = e.id_ecriture
        LEFT JOIN (
            SELECT
                p.id_facture_fournisseur,
                SUM(p.montant_paiement_fournisseur) AS total_paye
            FROM paiement_fournisseur p
            INNER JOIN ecriture_comptable pe
                ON pe.id_ecriture = p.id_ecriture
            WHERE NOT EXISTS (
                SELECT 1
                FROM ecriture_comptable r
                WHERE r.libelle_ecriture =
                    CONCAT('CONTREPASSATION ECRITURE #', pe.id_ecriture)
                  AND r.statut_ecriture = 'VALIDE'
            )
            GROUP BY p.id_facture_fournisseur
        ) p ON ff.id_facture_fournisseur = p.id_facture_fournisseur
        WHERE e.statut_ecriture = 'VALIDE'
        AND ff.statut_fournisseur <> 'ANNULEE'
        AND ff.montant_ttc_fournisseur > COALESCE(p.total_paye, 0)
    ";

    if ($idExercice !== null) {
        $sqlFournisseurs .= " AND e.id_exercice = :id_exercice";
    }

    $requete = $this->pdo->prepare($sqlFournisseurs);

    $requete->execute(
        $idExercice !== null
            ? ['id_exercice' => $idExercice]
            : []
    );

    $fournisseurs = $requete->fetch(PDO::FETCH_ASSOC);

    return [
        'nombre_factures_clients' => (int) $clients['nombre_impayees'],
        'reste_clients' => (string) $clients['reste_total'],
        'nombre_factures_fournisseurs' => (int) $fournisseurs['nombre_impayees'],
        'reste_fournisseurs' => (string) $fournisseurs['reste_total']
    ];
}


}
