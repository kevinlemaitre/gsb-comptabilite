
<?php

class ExerciceComptable
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function obtenirTous(?string $recherche = null): array
    {
        $sql = "SELECT * FROM EXERCICE_COMPTABLE WHERE 1=1";
        $parametres = [];

        if ($recherche !== null && $recherche !== '') {
            $sql .= " AND (
                libelle_exercice LIKE :recherche
                OR statut_exercice LIKE :recherche
            )";
            $parametres['recherche'] = '%' . $recherche . '%';
        }

        $sql .= " ORDER BY date_debut DESC";

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    public function obtenirParId(int $id): ?array
    {
        $requete = $this->pdo->prepare(
            "SELECT * FROM EXERCICE_COMPTABLE
             WHERE id_exercice = :id"
        );

        $requete->execute(['id' => $id]);
        $exercice = $requete->fetch();

        return $exercice ?: null;
    }

    public function verifierChevauchement(
        string $dateDebut,
        string $dateFin,
        ?int $idExclu = null
    ): bool {
        $sql = "SELECT COUNT(*) FROM EXERCICE_COMPTABLE
                WHERE date_debut <= :date_fin
                AND date_fin >= :date_debut";

        $parametres = [
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin
        ];

        if ($idExclu !== null) {
            $sql .= " AND id_exercice != :id";
            $parametres['id'] = $idExclu;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn() > 0;
    }

    public function ajouter(array $donnees): bool
    {
        $sql = "INSERT INTO EXERCICE_COMPTABLE (
                    libelle_exercice,
                    date_debut,
                    date_fin,
                    statut_exercice
                ) VALUES (
                    :libelle_exercice,
                    :date_debut,
                    :date_fin,
                    'OUVERT'
                )";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute($donnees);
    }

    public function modifier(int $id, array $donnees): bool
    {
        $sql = "UPDATE EXERCICE_COMPTABLE SET
                    libelle_exercice = :libelle_exercice,
                    date_debut = :date_debut,
                    date_fin = :date_fin
                WHERE id_exercice = :id
                AND statut_exercice != 'CLOTURE'";

        $donnees['id'] = $id;

        $requete = $this->pdo->prepare($sql);

        return $requete->execute($donnees);
    }

    public function changerStatut(int $id, string $statut): bool
    {
        $sql = "UPDATE EXERCICE_COMPTABLE
                SET statut_exercice = :statut
                WHERE id_exercice = :id
                AND statut_exercice != 'CLOTURE'";

        $requete = $this->pdo->prepare($sql);

        return $requete->execute([
            'statut' => $statut,
            'id' => $id
        ]);
    }

    public function cloturer(int $id): bool
    {
        $this->pdo->beginTransaction();

        try {
            $requete = $this->pdo->prepare("
                SELECT id_exercice, date_debut, date_fin, statut_exercice
                FROM EXERCICE_COMPTABLE
                WHERE id_exercice = :id
                FOR UPDATE
            ");
            $requete->execute(['id' => $id]);
            $exercice = $requete->fetch(PDO::FETCH_ASSOC);

            if (!$exercice || $exercice['statut_exercice'] !== 'OUVERT') {
                throw new DomainException(
                    'Seul un exercice ouvert peut être clôturé.'
                );
            }

            $requete = $this->pdo->prepare("
                SELECT id_ecriture
                FROM ECRITURE_COMPTABLE
                WHERE id_exercice = :id
                FOR UPDATE
            ");
            $requete->execute(['id' => $id]);
            $requete->fetchAll(PDO::FETCH_COLUMN);

            $requete = $this->pdo->prepare("
                SELECT COUNT(*)
                FROM ECRITURE_COMPTABLE e
                LEFT JOIN JOURNAL_COMPTABLE j
                    ON j.id_journal = e.id_journal
                WHERE e.id_exercice = :id
                  AND (
                      e.statut_ecriture <> 'VALIDE'
                      OR j.id_journal IS NULL
                      OR j.actif_journal <> 1
                      OR e.numero_piece IS NULL
                      OR TRIM(e.numero_piece) = ''
                      OR e.date_ecriture < :date_debut
                      OR e.date_ecriture > :date_fin
                      OR (
                          SELECT COUNT(*)
                          FROM LIGNE_ECRITURE le
                          WHERE le.id_ecriture = e.id_ecriture
                      ) < 2
                      OR (
                          SELECT COALESCE(SUM(le.montant_debit), 0)
                          FROM LIGNE_ECRITURE le
                          WHERE le.id_ecriture = e.id_ecriture
                      ) <> (
                          SELECT COALESCE(SUM(le.montant_credit), 0)
                          FROM LIGNE_ECRITURE le
                          WHERE le.id_ecriture = e.id_ecriture
                      )
                      OR EXISTS (
                          SELECT 1
                          FROM LIGNE_ECRITURE le
                          WHERE le.id_ecriture = e.id_ecriture
                            AND (
                                le.montant_debit < 0
                                OR le.montant_credit < 0
                                OR NOT (
                                    (le.montant_debit > 0 AND le.montant_credit = 0)
                                    OR
                                    (le.montant_credit > 0 AND le.montant_debit = 0)
                                )
                            )
                      )
                      OR EXISTS (
                          SELECT 1
                          FROM ECRITURE_COMPTABLE autre
                          WHERE autre.id_journal = e.id_journal
                            AND autre.numero_piece = e.numero_piece
                            AND autre.id_ecriture <> e.id_ecriture
                      )
                  )
            ");
            $requete->execute([
                'id' => $id,
                'date_debut' => $exercice['date_debut'],
                'date_fin' => $exercice['date_fin']
            ]);
            $ecrituresNonConformes = (int) $requete->fetchColumn();

            if ($ecrituresNonConformes > 0) {
                throw new DomainException(
                    'Clôture impossible : l’exercice contient des écritures non validées ou non conformes.'
                );
            }

            if ($this->facturesIncoherentes($id) > 0) {
                throw new DomainException(
                    'Clôture impossible : le statut de factures ne correspond pas aux paiements enregistrés.'
                );
            }

            $requete = $this->pdo->prepare("
                UPDATE EXERCICE_COMPTABLE
                SET statut_exercice = 'CLOTURE',
                    date_cloture = CURDATE()
                WHERE id_exercice = :id
                  AND statut_exercice = 'OUVERT'
            ");
            $requete->execute(['id' => $id]);

            if ($requete->rowCount() !== 1) {
                throw new DomainException(
                    'La clôture de l’exercice a échoué.'
                );
            }

            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function facturesIncoherentes(int $idExercice): int
    {
        $total = 0;

        foreach ([
            [
                'facture' => 'FACTURE_CLIENT',
                'paiement' => 'PAIEMENT_CLIENT',
                'id_facture' => 'id_facture_client',
                'montant_facture' => 'montant_ttc_client',
                'montant_paiement' => 'montant_paiement_client',
                'date_emission' => 'date_emission_client',
                'date_paiement' => 'date_paiement_client',
                'statut' => 'statut_client'
            ],
            [
                'facture' => 'FACTURE_FOURNISSEUR',
                'paiement' => 'PAIEMENT_FOURNISSEUR',
                'id_facture' => 'id_facture_fournisseur',
                'montant_facture' => 'montant_ttc_fournisseur',
                'montant_paiement' => 'montant_paiement_fournisseur',
                'date_emission' => 'date_emission_fournisseur',
                'date_paiement' => 'date_paiement_fournisseur',
                'statut' => 'statut_fournisseur'
            ]
        ] as $definition) {
            $requete = $this->pdo->prepare("
                SELECT COUNT(*)
                FROM {$definition['facture']} f
                INNER JOIN ECRITURE_COMPTABLE e
                    ON e.id_ecriture = f.id_ecriture
                WHERE (
                    e.id_exercice = :id_exercice
                    OR EXISTS (
                        SELECT 1
                        FROM {$definition['paiement']} p
                        INNER JOIN ECRITURE_COMPTABLE pe
                            ON pe.id_ecriture = p.id_ecriture
                        WHERE p.{$definition['id_facture']} = f.{$definition['id_facture']}
                          AND pe.id_exercice = :id_paiement_exercice
                    )
                )
                  AND (
                      f.{$definition['statut']} NOT IN (
                          'EN_ATTENTE', 'PAYEE', 'ANNULEE'
                      )
                      OR (
                          f.{$definition['statut']} = 'PAYEE'
                          AND (
                              COALESCE((
                                  SELECT SUM(p.{$definition['montant_paiement']})
                                  FROM {$definition['paiement']} p
                                  INNER JOIN ECRITURE_COMPTABLE pe
                                      ON pe.id_ecriture = p.id_ecriture
                                  WHERE p.{$definition['id_facture']} = f.{$definition['id_facture']}
                                    AND NOT EXISTS (
                                        SELECT 1
                                        FROM ECRITURE_COMPTABLE r
                                        WHERE r.libelle_ecriture =
                                            CONCAT('CONTREPASSATION ECRITURE #', pe.id_ecriture)
                                          AND r.statut_ecriture = 'VALIDE'
                                    )
                              ), 0) <> f.{$definition['montant_facture']}
                              OR EXISTS (
                                  SELECT 1
                                  FROM {$definition['paiement']} p
                                  INNER JOIN ECRITURE_COMPTABLE pe
                                      ON pe.id_ecriture = p.id_ecriture
                                  WHERE p.{$definition['id_facture']} = f.{$definition['id_facture']}
                                    AND pe.statut_ecriture <> 'VALIDE'
                                    AND NOT EXISTS (
                                        SELECT 1
                                        FROM ECRITURE_COMPTABLE r
                                        WHERE r.libelle_ecriture =
                                            CONCAT('CONTREPASSATION ECRITURE #', pe.id_ecriture)
                                          AND r.statut_ecriture = 'VALIDE'
                                    )
                              )
                          )
                      )
                      OR (
                          f.{$definition['statut']} = 'EN_ATTENTE'
                          AND COALESCE((
                              SELECT SUM(p.{$definition['montant_paiement']})
                              FROM {$definition['paiement']} p
                              INNER JOIN ECRITURE_COMPTABLE pe
                                  ON pe.id_ecriture = p.id_ecriture
                              WHERE p.{$definition['id_facture']} = f.{$definition['id_facture']}
                                AND NOT EXISTS (
                                    SELECT 1
                                    FROM ECRITURE_COMPTABLE r
                                    WHERE r.libelle_ecriture =
                                        CONCAT('CONTREPASSATION ECRITURE #', pe.id_ecriture)
                                      AND r.statut_ecriture = 'VALIDE'
                                )
                          ), 0) >= f.{$definition['montant_facture']}
                          AND NOT EXISTS (
                              SELECT 1
                              FROM {$definition['paiement']} p
                              INNER JOIN ECRITURE_COMPTABLE pe
                                  ON pe.id_ecriture = p.id_ecriture
                              WHERE p.{$definition['id_facture']} = f.{$definition['id_facture']}
                                AND pe.statut_ecriture <> 'VALIDE'
                                AND NOT EXISTS (
                                    SELECT 1
                                    FROM ECRITURE_COMPTABLE r
                                    WHERE r.libelle_ecriture =
                                        CONCAT('CONTREPASSATION ECRITURE #', pe.id_ecriture)
                                      AND r.statut_ecriture = 'VALIDE'
                                )
                          )
                      )
                      OR (
                          f.{$definition['statut']} = 'ANNULEE'
                          AND (
                              NOT EXISTS (
                                  SELECT 1
                                  FROM ECRITURE_COMPTABLE r
                                  WHERE r.libelle_ecriture =
                                      CONCAT('CONTREPASSATION ECRITURE #', e.id_ecriture)
                                    AND r.statut_ecriture = 'VALIDE'
                              )
                              OR COALESCE((
                                  SELECT SUM(p.{$definition['montant_paiement']})
                                  FROM {$definition['paiement']} p
                                  INNER JOIN ECRITURE_COMPTABLE pe
                                      ON pe.id_ecriture = p.id_ecriture
                                  WHERE p.{$definition['id_facture']} = f.{$definition['id_facture']}
                                    AND NOT EXISTS (
                                        SELECT 1
                                        FROM ECRITURE_COMPTABLE r
                                        WHERE r.libelle_ecriture =
                                            CONCAT('CONTREPASSATION ECRITURE #', pe.id_ecriture)
                                          AND r.statut_ecriture = 'VALIDE'
                                    )
                              ), 0) > 0
                          )
                      )
                      OR COALESCE((
                          SELECT SUM(p.{$definition['montant_paiement']})
                          FROM {$definition['paiement']} p
                          INNER JOIN ECRITURE_COMPTABLE pe
                              ON pe.id_ecriture = p.id_ecriture
                          WHERE p.{$definition['id_facture']} = f.{$definition['id_facture']}
                            AND NOT EXISTS (
                                SELECT 1
                                FROM ECRITURE_COMPTABLE r
                                WHERE r.libelle_ecriture =
                                    CONCAT('CONTREPASSATION ECRITURE #', pe.id_ecriture)
                                  AND r.statut_ecriture = 'VALIDE'
                            )
                      ), 0) > f.{$definition['montant_facture']}
                      OR EXISTS (
                          SELECT 1
                          FROM {$definition['paiement']} p
                          WHERE p.{$definition['id_facture']} = f.{$definition['id_facture']}
                            AND p.{$definition['date_paiement']} < f.{$definition['date_emission']}
                      )
                  )
            ");
            $requete->execute([
                'id_exercice' => $idExercice,
                'id_paiement_exercice' => $idExercice
            ]);
            $total += (int) $requete->fetchColumn();
        }

        return $total;
    }
}
