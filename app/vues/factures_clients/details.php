
<?php
$e = fn($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
?>

<h1>Détail de la facture</h1>

<div id="facture-details-page" class="facture-details">

<h2>Informations générales</h2>

<table>
    <tr>
        <th>Numéro</th>
        <td><?= $e($facture['numero_facture_client']) ?></td>
    </tr>
    <tr>
        <th>Client</th>
        <td><?= $e($facture['nom_client'] . ' ' . $facture['prenom_client']) ?></td>
    </tr>
    <tr>
        <th>E-mail</th>
        <td><?= $e($facture['email_client'] ?? '') ?></td>
    </tr>
    <tr>
        <th>Date d'émission</th>
        <td><?= $e($facture['date_emission_client']) ?></td>
    </tr>
    <tr>
        <th>Date d'échéance</th>
        <td><?= $e($facture['date_echeance_client']) ?></td>
    </tr>
    <tr>
        <th>Statut</th>
        <?php
        $classeStatutClient = match ($facture['statut_client']) {
            'VALIDEE' => 'badge-validee',
            'ANNULEE' => 'badge-annulee',
            default => 'badge-brouillon',
        };
        ?>
        <td><span class="<?= $classeStatutClient ?>"><?= $e($facture['statut_client']) ?></span></td>
    </tr>
</table>

<h2>Montants</h2>

<table>
    <tr>
        <th>Montant HT</th>
        <td><?= number_format((float) $facture['montant_ht_client'], 2, ',', ' ') ?> €</td>
    </tr>
    <tr>
        <th>TVA</th>
        <td><?= number_format((float) $facture['montant_tva_client'], 2, ',', ' ') ?> €</td>
    </tr>
    <tr>
        <th>Montant TTC</th>
        <td><strong><?= number_format((float) $facture['montant_ttc_client'], 2, ',', ' ') ?> €</strong></td>
    </tr>
</table>

<h2>Écriture comptable associée</h2>

<p>
    Pièce : <?= $e($facture['numero_piece']) ?><br>
    Date : <?= $e($facture['date_ecriture']) ?><br>
    Libellé : <?= $e($facture['libelle_ecriture']) ?><br>
    Statut :
    <span class="<?= $facture['statut_ecriture'] === 'VALIDE' ? 'statut-actif' : 'badge-brouillon' ?>">
        <?= $e($facture['statut_ecriture']) ?>
    </span>
</p>

<table>
    <thead>
        <tr>
            <th>Compte</th>
            <th>Libellé</th>
            <th>Débit</th>
            <th>Crédit</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($lignes as $ligne): ?>
            <tr>
                <td><?= $e($ligne['numero_compte']) ?></td>
                <td><?= $e($ligne['libelle_ligne']) ?></td>
                <td><?= number_format((float) $ligne['montant_debit'], 2, ',', ' ') ?> €</td>
                <td><?= number_format((float) $ligne['montant_credit'], 2, ',', ' ') ?> €</td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<a
    href="index.php?page=export_facture_client_pdf&id=<?= (int) $facture['id_facture_client'] ?>"
    class="btn btn-primary"
    target="_blank"
>
    Télécharger la facture PDF
</a>

<?php if ($facture['statut_client'] === 'BROUILLON'): ?>
    <p>
        <a href="index.php?page=modifier_facture_client&id=<?= (int) $facture['id_facture_client'] ?>">
            Modifier cette facture
        </a>
    </p>
<?php endif; ?>

<p>
    <a href="index.php?page=factures_clients">Retour aux factures</a>
</p>

</div>
