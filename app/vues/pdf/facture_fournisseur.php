
<?php
function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

function euros($montant): string
{
    return number_format((float) $montant, 2, ',', ' ') . ' €';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture fournisseur <?= e($facture['numero_facture_fournisseur']) ?></title>

    <style>
        @page {
            margin: 35px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #263238;
            font-size: 11px;
        }

        .header {
            border-bottom: 3px solid #4232c2;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .entreprise {
            font-size: 24px;
            font-weight: bold;
            color: #4232c2;
        }

        .sous-titre {
            color: #666;
            margin-top: 5px;
        }

        .titre {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .bloc {
            width: 100%;
            margin-bottom: 25px;
        }

        .bloc td {
            width: 50%;
            vertical-align: top;
            padding: 8px;
        }

        .label {
            color: #777;
            font-size: 10px;
            margin-bottom: 5px;
        }

        .valeur {
            font-weight: bold;
            font-size: 12px;
        }

        .montants {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        .montants th {
            background-color: #4232c2;
            color: white;
            padding: 12px;
            text-align: left;
        }

        .montants td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        .droite {
            text-align: right;
        }

        .total {
            font-weight: bold;
            font-size: 14px;
            color: #4232c2;
        }

        .statut {
            margin-top: 25px;
            padding: 12px;
            background-color: #f0efff;
        }

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            color: #777;
            border-top: 1px solid #ddd;
            padding-top: 10px;
            font-size: 9px;
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="entreprise">GSB</div>
        <div class="sous-titre">
            Galaxy Swiss Bourdin — Comptabilité générale
        </div>
    </div>

    <div class="titre">FACTURE FOURNISSEUR</div>

    <table class="bloc">
        <tr>
            <td>
                <div class="label">FOURNISSEUR</div>

                <div class="valeur">
                    <?= e($facture['raison_sociale']) ?>
                </div>

                <p><?= e($facture['adresse_fournisseur']) ?></p>
                <p><?= e($facture['email_fournisseur']) ?></p>
                <p><?= e($facture['telephone_fournisseur']) ?></p>
                <p>SIRET : <?= e($facture['siret']) ?></p>
            </td>

            <td>
                <div class="label">INFORMATIONS FACTURE</div>

                <p>
                    Numéro :
                    <strong><?= e($facture['numero_facture_fournisseur']) ?></strong>
                </p>

                <p>
                    Date d'émission :
                    <?= e($facture['date_emission_fournisseur']) ?>
                </p>

                <p>
                    Date d'échéance :
                    <?= e($facture['date_echeance_fournisseur']) ?>
                </p>

                <p>
                    Pièce comptable :
                    <?= e($facture['numero_piece']) ?>
                </p>
            </td>
        </tr>
    </table>

    <table class="montants">
        <thead>
            <tr>
                <th>Désignation</th>
                <th class="droite">Montant</th>
            </tr>
        </thead>

        <tbody>
            <tr>
                <td>Montant hors taxes (HT)</td>
                <td class="droite">
                    <?= euros($facture['montant_ht_fournisseur']) ?>
                </td>
            </tr>

            <tr>
                <td>TVA</td>
                <td class="droite">
                    <?= euros($facture['montant_tva_fournisseur']) ?>
                </td>
            </tr>

            <tr class="total">
                <td>Total toutes taxes comprises (TTC)</td>
                <td class="droite">
                    <?= euros($facture['montant_ttc_fournisseur']) ?>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="statut">
        Statut de la facture :
        <strong><?= e($facture['statut_fournisseur']) ?></strong>
    </div>

    <div class="footer">
        GSB — Galaxy Swiss Bourdin | Document généré automatiquement
    </div>

</body>
</html>
