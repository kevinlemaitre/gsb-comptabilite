
<div class="page-header">
    <h1>Balance générale</h1>
    <p>Synthèse des mouvements et des soldes des comptes comptables.</p>
</div>

<a
    href="index.php?page=export_balance_pdf"
    class="btn btn-primary"
>
    Exporter la balance en PDF
</a>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Numéro de compte</th>
                <th>Libellé</th>
                <th>Total débit (€)</th>
                <th>Total crédit (€)</th>
                <th>Solde débiteur (€)</th>
                <th>Solde créditeur (€)</th>
            </tr>
        </thead>

        <tbody>
            <?php if (empty($balance)): ?>
                <tr>
                    <td colspan="6">Aucun mouvement comptable validé.</td>
                </tr>
            <?php else: ?>

                <?php foreach ($balance as $compte): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($compte['numero_compte']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($compte['libelle_compte']) ?>
                        </td>

                        <td class="montant">
                            <?= number_format((float) $compte['total_debit'], 2, ',', ' ') ?>
                        </td>

                        <td class="montant">
                            <?= number_format((float) $compte['total_credit'], 2, ',', ' ') ?>
                        </td>

                        <td class="montant">
                            <?= number_format($compte['solde_debiteur'], 2, ',', ' ') ?>
                        </td>

                        <td class="montant">
                            <?= number_format($compte['solde_crediteur'], 2, ',', ' ') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <tr>
                    <th colspan="2">Totaux généraux</th>

                    <th class="montant">
                        <?= number_format($totalDebit, 2, ',', ' ') ?>
                    </th>

                    <th class="montant">
                        <?= number_format($totalCredit, 2, ',', ' ') ?>
                    </th>

                    <th class="montant">
                        <?= number_format($totalSoldeDebiteur, 2, ',', ' ') ?>
                    </th>

                    <th class="montant">
                        <?= number_format($totalSoldeCrediteur, 2, ',', ' ') ?>
                    </th>
                </tr>

            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if (!empty($balance)): ?>
    <div class="info-card">
        <h3>Contrôle de la balance</h3>

        <?php if (round($totalDebit, 2) === round($totalCredit, 2)): ?>
            <p>La balance est équilibrée : le total des débits est égal au total des crédits.</p>
        <?php else: ?>
            <p>Attention : la balance présente un écart entre les débits et les crédits.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>
