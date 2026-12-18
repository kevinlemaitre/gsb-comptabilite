
<h2>Modifier un exercice comptable</h2>

<?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger">
        <ul>
            <?php foreach ($erreurs as $erreur): ?>
                <li><?= htmlspecialchars($erreur) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST"
      action="index.php?page=modifier_exercice&id=<?= (int) $id ?>">

    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <div>
        <label>Libellé de l'exercice</label>
        <input
            type="text"
            name="libelle_exercice"
            maxlength="100"
            required
            value="<?= htmlspecialchars($donnees['libelle_exercice']) ?>"
        >
    </div>

    <div>
        <label>Date de début</label>
        <input
            type="date"
            name="date_debut"
            required
            value="<?= htmlspecialchars($donnees['date_debut']) ?>"
        >
    </div>

    <div>
        <label>Date de fin</label>
        <input
            type="date"
            name="date_fin"
            required
            value="<?= htmlspecialchars($donnees['date_fin']) ?>"
        >
    </div>

    <button type="submit" class="btn btn-primary">
        Enregistrer les modifications
    </button>

    <a href="index.php?page=exercices">Annuler</a>
</form>
