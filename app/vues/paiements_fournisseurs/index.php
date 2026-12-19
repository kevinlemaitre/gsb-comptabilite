
<div class="page-header">
    <div>
        <h1>Paiements fournisseurs</h1>
        <p>Consultez les factures fournisseurs restant à régler et enregistrez leurs paiements.</p>
    </div>
    <a href="index.php?page=creer_paiement_fournisseur" class="btn">+ Créer un paiement fournisseur</a>
</div>

<?php if (empty($factures)): ?>
    <p>Aucune facture fournisseur ne nécessite actuellement de règlement.</p>
<?php else: ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Numéro de facture</th>
                    <th>Fournisseur</th>
                    <th>Date d'émission</th>
                    <th>Montant TTC</th>
                    <th>Déjà payé</th>
                    <th>Reste dû</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($factures as $facture): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($facture['numero_facture_fournisseur']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($facture['raison_sociale']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($facture['date_emission_fournisseur']) ?>
                        </td>

                        <td>
                            <?= number_format((float) $facture['montant_ttc_fournisseur'], 2, ',', ' ') ?> €
                        </td>

                        <td>
                            <?= number_format((float) $facture['montant_paye'], 2, ',', ' ') ?> €
                        </td>

                        <td>
                            <?= number_format((float) $facture['reste_du'], 2, ',', ' ') ?> €
                        </td>

                        <td>
                            <a href="index.php?page=creer_paiement_fournisseur&id_facture=<?= (int) $facture['id_facture_fournisseur'] ?>" class="btn btn-sm">
                                Enregistrer un paiement
                            </a>

                            <br>

                            <a href="index.php?page=historique_paiements_fournisseur&id=<?= (int) $facture['id_facture_fournisseur'] ?>" class="btn btn-secondary btn-sm">
                                Historique
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>
