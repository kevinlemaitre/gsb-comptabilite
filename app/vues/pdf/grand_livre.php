
<?php

$totalDebit = 0;
$totalCredit = 0;
$solde = 0;

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #222;
        }

        h1 {
            text-align: center;
            color: #17365D;
            margin-bottom: 5px;
        }

        .sous-titre {
            text-align: center;
            margin-bottom: 20px;
            color: #555;
        }

        .informations {
            margin-bottom: 20px;
            padding: 10px;
            background-color: #e8eef5;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 6px;
        }

        th {
            background-color: #17365D;
            color: white;
            text-align: center;
        }

        td {
            text-align: left;
        }

        .montant {
            text-align: right;
            white-space: nowrap;
        }

        .solde {
            text-align: right;
            font-weight: bold;
        }

        .total {
            font-weight: bold;
            background-color: #e8eef5;
        }

        .pied {
            margin-top: 25px;
            text-align: right;
            color: #666;
        }
    </style>
</head>

<body>

    <h1>GSB — Galaxy Swiss Bourdin</h1>

    <div class="sous-titre">
        Comptabilité générale — Grand livre comptable
    </div>

    <div class="informations">
        <strong>Compte :</strong>
        <?= htmlspecialchars($compte['numero_compte']) ?>

        &nbsp; — &nbsp;

        <strong>Libellé :</strong>
        <?= htmlspecialchars($compte['libelle_compte']) ?>

        <br>

        <strong>Nombre de mouvements :</strong>
        <?= count($mouvements) ?>
    </div>

    <table>

        <thead>
            <tr>
                <th>Date</th>
                <th>Pièce</th>
                <th>Journal</th>
                <th>Libellé</th>
                <th>Débit (€)</th>
                <th>Crédit (€)</th>
                <th>Solde (€)</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($mouvements as $mouvement): ?>

                <?php

                $debit = Montant::versCentimes(
                    (string) $mouvement['montant_debit']
                );
                $credit = Montant::versCentimes(
                    (string) $mouvement['montant_credit']
                );

                $totalDebit = Montant::ajouterCentimes($totalDebit, $debit);
                $totalCredit = Montant::ajouterCentimes($totalCredit, $credit);

                $solde = Montant::ajouterCentimesSignes(
                    $solde,
                    $debit - $credit
                );

                ?>

                <tr>

                    <td>
                        <?= htmlspecialchars(
                            date('d/m/Y', strtotime($mouvement['date_ecriture']))
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($mouvement['numero_piece']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($mouvement['code_journal']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($mouvement['libelle_ecriture']) ?>
                    </td>

                    <td class="montant">
                        <?= Montant::formaterCentimesSansDevise($debit) ?>
                    </td>

                    <td class="montant">
                        <?= Montant::formaterCentimesSansDevise($credit) ?>
                    </td>

                    <td class="solde">
                        <?= Montant::formaterCentimesSansDevise(abs($solde)) ?>
                        <?= $solde >= 0 ? 'D' : 'C' ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

        <tfoot>

            <tr class="total">

                <td colspan="4">TOTAUX</td>

                <td class="montant">
                    <?= Montant::formaterCentimesSansDevise($totalDebit) ?> €
                </td>

                <td class="montant">
                    <?= Montant::formaterCentimesSansDevise($totalCredit) ?> €
                </td>

                <td class="solde">
                    <?= Montant::formaterCentimesSansDevise(abs($solde)) ?>
                    <?= $solde >= 0 ? 'D' : 'C' ?>
                </td>

            </tr>

        </tfoot>

    </table>

    <div class="pied">
        Document généré le <?= date('d/m/Y à H:i') ?>
    </div>

</body>
</html>
