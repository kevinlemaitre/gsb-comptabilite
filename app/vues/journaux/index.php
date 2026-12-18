
<div class="page-header">
    <h1>Journaux comptables</h1>

    <a href="index.php?page=creer_journal" class="btn btn-primary">
        Nouveau journal
    </a>
</div>

<form method="GET" action="index.php" class="search-form">
    <input type="hidden" name="page" value="journaux">

    <input
        type="text"
        name="recherche"
        placeholder="Rechercher un journal..."
        value="<?= htmlspecialchars($recherche ?? '') ?>"
    >

    <button type="submit" class="btn btn-primary">
        Rechercher
    </button>
</form>

<?php if (!empty($_SESSION['message_succes'])): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($_SESSION['message_succes']) ?>
    </div>

    <?php unset($_SESSION['message_succes']); ?>
<?php endif; ?>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Libellé</th>
                <th>Type</th>
                <th>Statut</th>
            </tr>
        </thead>

        <tbody>
            <?php if (empty($journaux)): ?>
                <tr>
                    <td colspan="4">Aucun journal trouvé.</td>
                </tr>
            <?php else: ?>

                <?php foreach ($journaux as $journal): ?>
                    <tr>
                        <td><?= htmlspecialchars($journal['code_journal']) ?></td>

                        <td><?= htmlspecialchars($journal['libelle_journal']) ?></td>

                        <td><?= htmlspecialchars($journal['type_journal']) ?></td>

                        <td>
                            <?= $journal['actif_journal'] ? 'Actif' : 'Inactif' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php endif; ?>
        </tbody>
    </table>
</div>
