
<h1>Historique des paiements fournisseurs</h1>

<p>
    Consultez les règlements enregistrés pour cette facture fournisseur.
</p>

<?php if (empty($paiements)): ?>

    <p>Aucun paiement n'a été enregistré pour cette facture.</p>

<?php else: ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date du paiement</th>
                    <th>Montant</th>
                    <th>Mode de paiement</th>
                    <th>Référence</th>
                    <th>Numéro de pièce</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($paiements as $paiement): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($paiement['date_paiement_fournisseur']) ?>
                        </td>

                        <td>
                            <?= number_format(
                                (float) $paiement['montant_paiement_fournisseur'],
                                2,
                                ',',
                                ' '
                            ) ?> €
                        </td>

                        <td>
                            <?= htmlspecialchars($paiement['mode_paiement_fournisseur']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($paiement['reference_paiement_fournisseur'] ?? '-') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($paiement['numero_piece'] ?? '-') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<p>
    <a href="index.php?page=paiements_fournisseurs">
        Retour aux paiements fournisseurs
    </a>
</p>
