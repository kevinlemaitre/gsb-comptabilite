
<div class="page-header">
    <h1>Modifier un journal comptable</h1>

    <a href="index.php?page=journaux" class="btn btn-secondary">
        Retour
    </a>
</div>

<?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger">
        <ul>
            <?php foreach ($erreurs as $erreur): ?>
                <li><?= htmlspecialchars($erreur) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="form-container">

    <form method="POST" action="index.php?page=modifier_journal&id=<?= (int) $journal['id_journal'] ?>">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken) ?>"
        >

        <div class="form-group">
            <label for="code_journal">Code du journal</label>

            <input
                type="text"
                id="code_journal"
                name="code_journal"
                maxlength="10"
                value="<?= htmlspecialchars($journal['code_journal']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="libelle_journal">Libellé du journal</label>

            <input
                type="text"
                id="libelle_journal"
                name="libelle_journal"
                maxlength="100"
                value="<?= htmlspecialchars($journal['libelle_journal']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="type_journal">Type de journal</label>

            <select id="type_journal" name="type_journal" required>
                <option value="">-- Sélectionner un type --</option>

                <?php
                $types = [
                    'Vente',
                    'Achat',
                    'Banque',
                    'Caisse',
                    'Opérations diverses'
                ];
                ?>

                <?php foreach ($types as $type): ?>
                    <option
                        value="<?= htmlspecialchars($type) ?>"
                        <?= $journal['type_journal'] === $type ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($type) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">
            Enregistrer les modifications
        </button>

    </form>

</div>
