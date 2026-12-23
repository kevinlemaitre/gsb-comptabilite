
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
                            <?= Montant::formaterDecimal($compte['total_debit']) ?>
                        </td>

                        <td class="montant">
                            <?= Montant::formaterDecimal($compte['total_credit']) ?>
                        </td>

                        <td class="montant">
                            <?= Montant::formaterDecimal($compte['solde_debiteur']) ?>
                        </td>

                        <td class="montant">
                            <?= Montant::formaterDecimal($compte['solde_crediteur']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <tr>
                    <th colspan="2">Totaux généraux</th>

                    <th class="montant">
                        <?= Montant::formaterDecimal($totalDebit) ?>
                    </th>

                    <th class="montant">
                        <?= Montant::formaterDecimal($totalCredit) ?>
                    </th>

                    <th class="montant">
                        <?= Montant::formaterDecimal($totalSoldeDebiteur) ?>
                    </th>

                    <th class="montant">
                        <?= Montant::formaterDecimal($totalSoldeCrediteur) ?>
                    </th>
                </tr>

            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if (!empty($balance)): ?>
    <div class="info-card">
        <h3>Contrôle de la balance</h3>

        <?php if ($equilibree): ?>
            <p>La balance est équilibrée : le total des débits est égal au total des crédits.</p>
        <?php else: ?>
            <p>Attention : la balance présente un écart entre les débits et les crédits.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>
