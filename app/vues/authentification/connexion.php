
<h2>Connexion à GSB Comptabilité</h2>

<?php if (!empty($erreur)): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($erreur) ?>
    </div>
<?php endif; ?>

<form method="POST" action="index.php?page=connexion">

    <input type="hidden" name="csrf_token"
       value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <div>
        <label for="email_utilisateur">Adresse e-mail</label>

        <input
            type="email"
            id="email_utilisateur"
            name="email_utilisateur"
            required
            autocomplete="username"
            value="<?= htmlspecialchars($email) ?>"
        >
    </div>

    <div>
        <label for="mot_de_passe">Mot de passe</label>

        <input
            type="password"
            id="mot_de_passe"
            name="mot_de_passe"
            required
            autocomplete="current-password"
        >
    </div>

    <button type="submit" class="btn btn-primary">
        Se connecter
    </button>

</form>
