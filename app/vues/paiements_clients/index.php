
<div class="page-header">
    <div>
        <h1>Paiements clients</h1>
        <p>Suivi des règlements et des factures clients.</p>
    </div>

    <a href="index.php?page=creer_paiement_client" class="btn btn-primary">
        Nouveau paiement
    </a>
</div>

<div class="card">
    <div class="card-header">
        <h2>Factures à régler</h2>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Facture</th>
                    <th>Client</th>
                    <th>Montant TTC</th>
                    <th>Déjà payé</th>
                    <th>Reste dû</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($factures)): ?>
                    <tr>
                        <td colspan="6" class="text-center">
                            Aucune facture ne nécessite actuellement de règlement.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($factures as $facture): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars(
                                    $facture['numero_facture_client'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $facture['nom_client'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= Montant::formaterDecimal($facture['montant_ttc_client']) ?> €
                            </td>

                            <td>
                                <?= Montant::formaterDecimal($facture['montant_paye']) ?> €
                            </td>

                            <td>
                                <strong>
                                    <?= Montant::formaterDecimal($facture['reste_du']) ?> €
                                </strong>
                            </td>

                            <td>
                                <a
                                    href="index.php?page=creer_paiement_client&id_facture=<?= (int) $facture['id_facture_client'] ?>"
                                    class="btn btn-primary btn-sm"
                                >
                                    Régler
                                </a>

                                <a
                                    href="index.php?page=historique_paiements_client&id=<?= (int) $facture['id_facture_client'] ?>"
                                    class="btn btn-secondary btn-sm"
                                >
                                    Historique
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
