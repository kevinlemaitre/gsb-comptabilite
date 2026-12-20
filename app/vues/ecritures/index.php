
<div class="container">
    <h1>Écritures comptables</h1>

    <p>Consultez l'ensemble des écritures comptables enregistrées.</p>

    <?php if (empty($ecritures)): ?>
        <div class="alert alert-info">
            Aucune écriture comptable enregistrée.
        </div>
    <?php else: ?>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Numéro de pièce</th>
                        <th>Date</th>
                        <th>Journal</th>
                        <th>Libellé</th>
                        <th>Débit</th>
                        <th>Crédit</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($ecritures as $ecriture): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($ecriture['numero_piece']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(date('d/m/Y', strtotime($ecriture['date_ecriture']))) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($ecriture['code_journal']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($ecriture['libelle_ecriture']) ?>
                            </td>

                            <td>
                                <?= number_format((float) $ecriture['total_debit'], 2, ',', ' ') ?> €
                            </td>

                            <td>
                                <?= number_format((float) $ecriture['total_credit'], 2, ',', ' ') ?> €
                            </td>

                            <td>
                                <span class="<?= $ecriture['statut_ecriture'] === 'VALIDE' ? 'statut-actif' : 'badge-brouillon' ?>">
                                    <?= htmlspecialchars($ecriture['statut_ecriture']) ?>
                                </span>
                            </td>

                            <td>
                                <a href="index.php?page=details_ecriture&id=<?= (int) $ecriture['id_ecriture'] ?>">
                                    Détails
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</div>
