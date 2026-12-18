
<h2>Modifier un utilisateur</h2>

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
    action="index.php?page=modifier_utilisateur&id=<?= (int) $id ?>">

    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <div>
        <label>Nom</label>
        <input type="text" name="nom_utilisateur" maxlength="100"
            required value="<?= htmlspecialchars($donnees['nom_utilisateur']) ?>">
    </div>

    <div>
        <label>Prénom</label>
        <input type="text" name="prenom_utilisateur" maxlength="100"
            required value="<?= htmlspecialchars($donnees['prenom_utilisateur']) ?>">
    </div>

    <div>
        <label>Adresse e-mail</label>
        <input type="email" name="email_utilisateur" maxlength="255"
            required value="<?= htmlspecialchars($donnees['email_utilisateur']) ?>">
    </div>

    <div>
        <label>Rôle</label>
        <select name="role" required>
            <?php foreach ($roles as $role): ?>
                <option value="<?= htmlspecialchars($role) ?>"
                    <?= $donnees['role'] === $role ? 'selected' : '' ?>>
                    <?= htmlspecialchars($role) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <hr>

    <p>Laisse ces champs vides si tu ne souhaites pas changer le mot de passe.</p>

    <div>
        <label>Nouveau mot de passe</label>
        <input type="password" name="mot_de_passe"
            minlength="12" autocomplete="new-password">
    </div>

    <div>
        <label>Confirmer le nouveau mot de passe</label>
        <input type="password" name="confirmation_mot_de_passe"
            minlength="12" autocomplete="new-password">
    </div>

    <button type="submit" class="btn btn-primary">
        Enregistrer les modifications
    </button>

    <a href="index.php?page=utilisateurs">Annuler</a>
</form>
