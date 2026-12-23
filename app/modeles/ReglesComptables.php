<?php

require_once __DIR__ . '/Montant.php';

class ReglesComptables
{
    public static function validerLignes(array $lignes): void
    {
        if (count($lignes) < 2) {
            throw new DomainException(
                'Une écriture doit contenir au moins deux lignes.'
            );
        }

        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($lignes as $ligne) {
            if (!array_key_exists('debit', $ligne) || !array_key_exists('credit', $ligne)) {
                throw new DomainException('Une ligne comptable est incomplète.');
            }

            $debit = Montant::versCentimes($ligne['debit']);
            $credit = Montant::versCentimes($ligne['credit']);

            if (($debit > 0) === ($credit > 0)) {
                throw new DomainException(
                    'Chaque ligne doit avoir soit un débit, soit un crédit.'
                );
            }

            $totalDebit = Montant::ajouterCentimes($totalDebit, $debit);
            $totalCredit = Montant::ajouterCentimes($totalCredit, $credit);
        }

        if ($totalDebit !== $totalCredit) {
            throw new DomainException('L’écriture comptable n’est pas équilibrée.');
        }
    }

    public static function numeroPieceExiste(
        PDO $pdo,
        int $idJournal,
        string $numeroPiece,
        ?int $idEcritureExclue = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM ECRITURE_COMPTABLE
            WHERE id_journal = :journal
              AND numero_piece = :numero
        ";
        $parametres = [
            'journal' => $idJournal,
            'numero' => $numeroPiece
        ];

        if ($idEcritureExclue !== null) {
            $sql .= ' AND id_ecriture != :id_ecriture';
            $parametres['id_ecriture'] = $idEcritureExclue;
        }

        $requete = $pdo->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn() > 0;
    }

    public static function mettreAJourLignes(
        PDO $pdo,
        int $idEcriture,
        array $lignes
    ): void {
        self::validerLignes($lignes);

        $requete = $pdo->prepare("
            DELETE FROM LIGNE_ECRITURE
            WHERE id_ecriture = :ecriture
              AND ordre_ligne > :nombre_lignes
        ");
        $requete->execute([
            'ecriture' => $idEcriture,
            'nombre_lignes' => count($lignes)
        ]);

        $requete = $pdo->prepare("
            UPDATE LIGNE_ECRITURE
            SET libelle_ligne = :libelle,
                montant_debit = :debit,
                montant_credit = :credit,
                id_compte = :compte
            WHERE id_ecriture = :ecriture
              AND ordre_ligne = :ordre
        ");
        $verification = $pdo->prepare("
            SELECT id_ligne
            FROM LIGNE_ECRITURE
            WHERE id_ecriture = :ecriture
              AND ordre_ligne = :ordre
        ");
        $insertion = $pdo->prepare("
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
            $parametres = [
                'libelle' => $ligne['libelle'],
                'debit' => $ligne['debit'],
                'credit' => $ligne['credit'],
                'compte' => $ligne['compte'],
                'ecriture' => $idEcriture,
                'ordre' => $index + 1
            ];
            $requete->execute($parametres);

            if ($requete->rowCount() === 0) {
                $verification->execute([
                    'ecriture' => $idEcriture,
                    'ordre' => $index + 1
                ]);

                if ($verification->fetchColumn() === false) {
                    $insertion->execute($parametres);
                }
            }
        }
    }

    public static function prochainNumeroPiece(
        PDO $pdo,
        int $idJournal,
        string $prefixe
    ): string {
        $requete = $pdo->prepare("
            SELECT numero_piece
            FROM ECRITURE_COMPTABLE
            WHERE id_journal = :journal
              AND numero_piece LIKE :prefixe
        ");
        $requete->execute([
            'journal' => $idJournal,
            'prefixe' => $prefixe . '-%'
        ]);

        $pattern = '/^' . preg_quote($prefixe, '/') . '-([0-9]+)$/D';
        $sequenceMaximale = 0;

        foreach ($requete->fetchAll(PDO::FETCH_COLUMN) as $numeroPiece) {
            if (preg_match($pattern, (string) $numeroPiece, $parties)) {
                $sequenceMaximale = max(
                    $sequenceMaximale,
                    (int) $parties[1]
                );
            }
        }

        if ($sequenceMaximale >= PHP_INT_MAX) {
            throw new DomainException('La séquence des numéros de pièces est épuisée.');
        }

        return $prefixe . '-' . sprintf('%03d', $sequenceMaximale + 1);
    }
}
