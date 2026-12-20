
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
            color: #555;
            margin-bottom: 25px;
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
            padding: 7px;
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

        .total {
            font-weight: bold;
            background-color: #e8eef5;
        }

        .equilibre {
            margin-top: 20px;
            padding: 10px;
            text-align: center;
            font-weight: bold;
            background-color: #e8f5e9;
            color: #216b35;
        }

        .alerte {
            margin-top: 20px;
            padding: 10px;
            text-align: center;
            font-weight: bold;
            background-color: #fdecea;
            color: #a12622;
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
        Comptabilité générale — Balance générale
    </div>

    <div class="informations">
        <strong>Document :</strong> Balance générale des comptes

        <br>

        <strong>Date de génération :</strong>
        <?= date('d/m/Y à H:i') ?>

        <br>

        <strong>Nombre de comptes :</strong>
        <?= count($balance) ?>
    </div>

    <table>

        <thead>
            <tr>
                <th>Numéro de compte</th>
                <th>Libellé du compte</th>
                <th>Total débit (€)</th>
                <th>Total crédit (€)</th>
                <th>Solde débiteur (€)</th>
                <th>Solde créditeur (€)</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($balance as $ligne): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($ligne['numero_compte']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($ligne['libelle_compte']) ?>
                    </td>

                    <td class="montant">
                        <?= number_format(
                            (float) $ligne['total_debit'],
                            2,
                            ',',
                            ' '
                        ) ?>
                    </td>

                    <td class="montant">
                        <?= number_format(
                            (float) $ligne['total_credit'],
                            2,
                            ',',
                            ' '
                        ) ?>
                    </td>

                    <td class="montant">
                        <?= number_format(
                            $ligne['solde_debiteur'],
                            2,
                            ',',
                            ' '
                        ) ?>
                    </td>

                    <td class="montant">
                        <?= number_format(
                            $ligne['solde_crediteur'],
                            2,
                            ',',
                            ' '
                        ) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

        <tfoot>

            <tr class="total">

                <td colspan="2">TOTAUX GÉNÉRAUX</td>

                <td class="montant">
                    <?= number_format($totalDebit, 2, ',', ' ') ?> €
                </td>

                <td class="montant">
                    <?= number_format($totalCredit, 2, ',', ' ') ?> €
                </td>

                <td class="montant">
                    <?= number_format(
                        $totalSoldeDebiteur,
                        2,
                        ',',
                        ' '
                    ) ?> €
                </td>

                <td class="montant">
                    <?= number_format(
                        $totalSoldeCrediteur,
                        2,
                        ',',
                        ' '
                    ) ?> €
                </td>

            </tr>

        </tfoot>

    </table>

    <?php if ($equilibree): ?>

        <div class="equilibre">
            BALANCE ÉQUILIBRÉE — TOTAL DÉBIT ÉGAL AU TOTAL CRÉDIT
        </div>

    <?php else: ?>

        <div class="alerte">
            ATTENTION — LA BALANCE N'EST PAS ÉQUILIBRÉE
        </div>

    <?php endif; ?>

    <div class="pied">
        GSB — Document généré automatiquement
    </div>

</body>
</html>
