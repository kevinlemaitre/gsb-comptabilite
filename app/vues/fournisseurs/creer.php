
<h1>Ajouter un fournisseur</h1>

<?php if (!empty($erreurs)): ?>
    <div class="alert-danger">
        <ul>
            <?php foreach ($erreurs as $erreur): ?>
                <li><?= htmlspecialchars($erreur) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="index.php?page=creer_fournisseur">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >

    <label>Raison sociale *</label>
    <input type="text" name="raison_sociale"
           value="<?= htmlspecialchars($donnees['raison_sociale']) ?>"
           required>

    <label>SIRET</label>
    <input type="text" name="siret" maxlength="14"
           value="<?= htmlspecialchars($donnees['siret']) ?>">

    <label>Email</label>
    <input type="email" name="email_fournisseur"
           value="<?= htmlspecialchars($donnees['email_fournisseur']) ?>">

    <label>Téléphone</label>
    <input type="text" name="telephone_fournisseur"
           value="<?= htmlspecialchars($donnees['telephone_fournisseur']) ?>">

    <label>Adresse</label>
    <input type="text" name="adresse_fournisseur"
           value="<?= htmlspecialchars($donnees['adresse_fournisseur']) ?>">

    <label>Code postal</label>
    <input type="text" name="code_postal_fournisseur" maxlength="5"
           value="<?= htmlspecialchars($donnees['code_postal_fournisseur']) ?>">

    <label>Ville</label>
    <input type="text" name="ville_fournisseur"
           value="<?= htmlspecialchars($donnees['ville_fournisseur']) ?>">

    <button type="submit">Enregistrer le fournisseur</button>

    <a href="index.php?page=fournisseurs">Annuler</a>

</form>
