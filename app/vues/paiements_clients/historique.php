
<div class="page-header">
    <div>
        <h1>Historique des paiements</h1>
        <p>Consulter les règlements associés à une facture client.</p>
    </div>

    <a href="index.php?page=paiements_clients" class="btn btn-secondary">
        Retour aux paiements
    </a>
</div>

<div class="card">
    <div class="card-header">
        <h2>Règlements enregistrés</h2>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Montant</th>
                    <th>Mode de paiement</th>
                    <th>Référence</th>
                    <th>Écriture comptable</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($paiements)): ?>
                    <tr>
                        <td colspan="5" class="text-center">
                            Aucun paiement enregistré pour cette facture.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($paiements as $paiement): ?>
                        <tr>
                            <td>
                                <?= date(
                                    'd/m/Y',
                                    strtotime($paiement['date_paiement_client'])
                                ) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= number_format(
                                        (float) $paiement['montant_paiement_client'],
                                        2,
                                        ',',
                                        ' '
                                    ) ?> €
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $paiement['mode_paiement_client'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $paiement['reference_paiement_client'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $paiement['numero_piece'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
