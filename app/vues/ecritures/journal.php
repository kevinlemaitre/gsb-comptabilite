
<div class="page-header">
    <h1>Journal comptable</h1>
    <p>Consultation des écritures comptables validées.</p>
</div>

<a href="index.php?page=export_journal_pdf"
   class="btn btn-primary">
    Exporter le journal en PDF
</a>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Journal</th>
                <th>Pièce</th>
                <th>Libellé</th>
                <th>Compte</th>
                <th>Libellé du compte</th>
                <th>Débit (€)</th>
                <th>Crédit (€)</th>
            </tr>
        </thead>

        <tbody>
            <?php if (empty($lignesJournal)): ?>
                <tr>
                    <td colspan="8">Aucune écriture validée pour le moment.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($lignesJournal as $ligne): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars(date('d/m/Y', strtotime($ligne['date_ecriture']))) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($ligne['code_journal']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($ligne['numero_piece']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($ligne['libelle_ecriture']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($ligne['numero_compte']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($ligne['libelle_compte']) ?>
                        </td>

                        <td class="montant">
                            <?= number_format((float) $ligne['montant_debit'], 2, ',', ' ') ?>
                        </td>

                        <td class="montant">
                            <?= number_format((float) $ligne['montant_credit'], 2, ',', ' ') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
