
<div class="page-header">
    <h1>Journaux comptables</h1>

    <?php if (($_SESSION['utilisateur']['role'] ?? '') === 'Administrateur'): ?>
        <a href="index.php?page=creer_journal" class="btn btn-primary">
            Nouveau journal
        </a>
    <?php endif; ?>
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
                <th>Actions</th>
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
                            <span class="<?= $journal['actif_journal'] ? 'statut-actif' : 'statut-inactif' ?>">
                                <?= $journal['actif_journal'] ? 'Actif' : 'Inactif' ?>
                            </span>
                        </td>

                        
                        <td>
                            <?php if (($_SESSION['utilisateur']['role'] ?? '') === 'Administrateur'): ?>
                            <a href="index.php?page=modifier_journal&id=<?= (int) $journal['id_journal'] ?>"
                            class="btn btn-primary">
                            Modifier
                            </a>

                        <form method="POST"
                        action="index.php?page=changer_statut_journal"
                        style="display: inline;">

                        <input type="hidden"
                         name="id"
                        value="<?= (int) $journal['id_journal'] ?>">

                        <input type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <button type="submit"
                            class="btn <?= $journal['actif_journal'] ? 'btn-danger' : 'btn-success' ?>">
                        <?= $journal['actif_journal'] ? 'Désactiver' : 'Réactiver' ?>
                        </button>
                        </form>
                            <?php endif; ?>
                        </td>

                    </tr>
                <?php endforeach; ?>

            <?php endif; ?>
        </tbody>
    </table>
</div>
