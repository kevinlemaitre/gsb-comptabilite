
<?php
$e = fn($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
?>

<h1>Factures clients</h1>

<p>
<a href="index.php?page=creer_facture_client" class="btn">
        + Nouvelle facture
    </a>
</p>

<form method="GET" action="index.php">
    <input type="hidden" name="page" value="factures_clients">

    <input
        type="text"
        name="recherche"
        placeholder="Numéro ou nom du client"
        value="<?= $e($recherche ?? '') ?>"
    >

    <select name="statut">
        <option value="">Tous les statuts</option>
        <option value="BROUILLON" <?= ($statut ?? '') === 'BROUILLON' ? 'selected' : '' ?>>Brouillon</option>
        <option value="EN_ATTENTE" <?= ($statut ?? '') === 'EN_ATTENTE' ? 'selected' : '' ?>>En attente de règlement</option>
        <option value="PAYEE" <?= ($statut ?? '') === 'PAYEE' ? 'selected' : '' ?>>Payée</option>
        <option value="ANNULEE" <?= ($statut ?? '') === 'ANNULEE' ? 'selected' : '' ?>>Annulée</option>
    </select>

    <button type="submit">Rechercher</button>
</form>

<table>
    <thead>
        <tr>
            <th>Numéro</th>
            <th>Client</th>
            <th>Date d'émission</th>
            <th>Échéance</th>
            <th>Montant TTC</th>
            <th>Statut</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>
        <?php if (empty($factures)): ?>
            <tr>
                <td colspan="7">Aucune facture trouvée.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($factures as $facture): ?>
                <tr>
                    <td><?= $e($facture['numero_facture_client']) ?></td>
                    <td><?= $e($facture['nom_client'] . ' ' . $facture['prenom_client']) ?></td>
                    <td><?= $e($facture['date_emission_client']) ?></td>
                    <td><?= $e($facture['date_echeance_client']) ?></td>
                    <td><?= Montant::formaterDecimal($facture['montant_ttc_client']) ?> €</td>
                    <td>
                        <?php
                        $classeStatutFacture = match ($facture['statut_client']) {
                            'EN_ATTENTE' => 'badge-validee',
                            'PAYEE' => 'badge-payee',
                            'ANNULEE' => 'badge-annulee',
                            default => 'badge-brouillon',
                        };
                        ?>
                        <span class="<?= $classeStatutFacture ?>">
                            <?= $e($facture['statut_client']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="index.php?page=details_facture_client&id=<?= (int) $facture['id_facture_client'] ?>" class="btn btn-sm">
                            Consulter
                        </a>

                        <?php if ($facture['statut_client'] === 'BROUILLON'): ?>
                            |
                            <a href="index.php?page=modifier_facture_client&id=<?= (int) $facture['id_facture_client'] ?>" class="btn btn-secondary btn-sm">
                                Modifier
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
