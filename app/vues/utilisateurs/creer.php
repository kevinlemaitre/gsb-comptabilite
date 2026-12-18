
<h2>Créer un utilisateur</h2>

<?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger">
        <ul>
            <?php foreach ($erreurs as $erreur): ?>
                <li><?= htmlspecialchars($erreur) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="index.php?page=creer_utilisateur">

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
            <option value="">Choisir un rôle</option>

            <?php foreach ($roles as $role): ?>
                <option value="<?= htmlspecialchars($role) ?>"
                    <?= $donnees['role'] === $role ? 'selected' : '' ?>>
                    <?= htmlspecialchars($role) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div>
        <label>Mot de passe</label>
        <input type="password" name="mot_de_passe"
            minlength="12" required autocomplete="new-password">
    </div>

    <div>
        <label>Confirmer le mot de passe</label>
        <input type="password" name="confirmation_mot_de_passe"
            minlength="12" required autocomplete="new-password">
    </div>

    <button type="submit" class="btn btn-primary">
        Créer l'utilisateur
    </button>

    <a href="index.php?page=utilisateurs">Annuler</a>
</form>
