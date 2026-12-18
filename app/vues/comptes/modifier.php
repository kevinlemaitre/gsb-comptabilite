
<div class="page-header">
    <h1>Modifier un compte comptable</h1>

    <a href="index.php?page=comptes" class="btn btn-secondary">
        Retour au plan comptable
    </a>
</div>

<?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger">
        <?php foreach ($erreurs as $erreur): ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" action="index.php?page=modifier_compte&id=<?= (int) $compte['id_compte'] ?>">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($csrfToken) ?>"
    >

    <div class="form-group">
        <label for="numero_compte">Numéro du compte</label>
        <input
            type="text"
            id="numero_compte"
            name="numero_compte"
            maxlength="20"
            required
            value="<?= htmlspecialchars($compte['numero_compte']) ?>"
        >
    </div>

    <div class="form-group">
        <label for="libelle_compte">Libellé du compte</label>
        <input
            type="text"
            id="libelle_compte"
            name="libelle_compte"
            maxlength="255"
            required
            value="<?= htmlspecialchars($compte['libelle_compte']) ?>"
        >
    </div>

    <div class="form-group">
        <label for="classe">Classe comptable</label>

        <select id="classe" name="classe" required>
            <?php for ($i = 1; $i <= 7; $i++): ?>
                <option
                    value="<?= $i ?>"
                    <?= ((int) $compte['classe'] === $i) ? 'selected' : '' ?>
                >
                    Classe <?= $i ?>
                </option>
            <?php endfor; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="compte_parent">Compte parent (facultatif)</label>

        <select id="compte_parent" name="compte_parent">
            <option value="">Aucun compte parent</option>

            <?php foreach ($comptesParents as $parent): ?>
                <?php if ((int) $parent['id_compte'] !== (int) $compte['id_compte']): ?>
                    <option
                        value="<?= htmlspecialchars($parent['numero_compte']) ?>"
                        <?= ($compte['compte_parent'] ?? '') === $parent['numero_compte'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $parent['numero_compte'] . ' - ' . $parent['libelle_compte']
                        ) ?>
                    </option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit" class="btn btn-primary">
        Enregistrer les modifications
    </button>

</form>
