
<div class="page-header">
    <h1>Grand livre comptable</h1>
    <p>Consultation des mouvements par compte comptable.</p>
</div>

<?php if (!empty($compteSelectionne)): ?>

    <a
        href="index.php?page=export_grand_livre_pdf&id_compte=<?= (int) $compteSelectionne['id_compte'] ?>"
        class="btn btn-primary"
    >
        Exporter le grand livre en PDF
    </a>

<?php endif; ?>

<div class="form-container">
    <form method="GET" action="index.php">
        <input type="hidden" name="page" value="grand_livre">

        <div class="form-group">
            <label for="id_compte">Sélectionner un compte</label>

            <select name="id_compte" id="id_compte" required>
                <option value="">-- Choisir un compte --</option>

                <?php foreach ($comptes as $compte): ?>
                    <option
                        value="<?= (int) $compte['id_compte'] ?>"
                        <?= ($compteSelectionne && (int) $compteSelectionne['id_compte'] === (int) $compte['id_compte']) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($compte['numero_compte'] . ' - ' . $compte['libelle_compte']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit">Consulter le grand livre</button>
    </form>
</div>

<?php if ($compteSelectionne): ?>

    <h2>
        Compte <?= htmlspecialchars($compteSelectionne['numero_compte']) ?>
        - <?= htmlspecialchars($compteSelectionne['libelle_compte']) ?>
    </h2>

    <?php
    $totalDebit = 0;
    $totalCredit = 0;
    $solde = 0;
    ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Journal</th>
                    <th>Pièce</th>
                    <th>Libellé</th>
                    <th>Débit (€)</th>
                    <th>Crédit (€)</th>
                    <th>Solde progressif (€)</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($mouvements)): ?>
                    <tr>
                        <td colspan="7">Aucun mouvement pour ce compte.</td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($mouvements as $mouvement): ?>

                        <?php
                        $debit = Montant::versCentimes(
                            (string) $mouvement['montant_debit']
                        );
                        $credit = Montant::versCentimes(
                            (string) $mouvement['montant_credit']
                        );

                        $totalDebit = Montant::ajouterCentimes($totalDebit, $debit);
                        $totalCredit = Montant::ajouterCentimes($totalCredit, $credit);
                        $solde = Montant::ajouterCentimesSignes(
                            $solde,
                            $debit - $credit
                        );
                        ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars(date('d/m/Y', strtotime($mouvement['date_ecriture']))) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($mouvement['code_journal']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($mouvement['numero_piece']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($mouvement['libelle_ligne'] ?: $mouvement['libelle_ecriture']) ?>
                            </td>

                            <td class="montant">
                                <?= Montant::formaterCentimesSansDevise($debit) ?>
                            </td>

                            <td class="montant">
                                <?= Montant::formaterCentimesSansDevise($credit) ?>
                            </td>

                            <td class="montant">
                                <?= Montant::formaterCentimesSansDevise(abs($solde)) ?>
                                <?= $solde > 0 ? 'D' : ($solde < 0 ? 'C' : '') ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    <tr>
                        <th colspan="4">Totaux</th>
                        <th><?= Montant::formaterCentimesSansDevise($totalDebit) ?></th>
                        <th><?= Montant::formaterCentimesSansDevise($totalCredit) ?></th>
                        <th>
                            <?= Montant::formaterCentimesSansDevise(abs($solde)) ?>
                            <?= $solde > 0 ? 'D' : ($solde < 0 ? 'C' : '') ?>
                        </th>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>
