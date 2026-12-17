
<h2>Ajouter un client</h2>

<?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger">
        <strong>Veuillez corriger les erreurs suivantes :</strong>

        <ul>
            <?php foreach ($erreurs as $erreur): ?>
                <li><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="index.php?page=creer_client">

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

    <label>Nom</label>
    <input type="text" name="nom_client"
           value="<?= htmlspecialchars($donnees['nom_client'], ENT_QUOTES, 'UTF-8') ?>"
           required>

    <label>Prénom</label>
    <input type="text" name="prenom_client"
           value="<?= htmlspecialchars($donnees['prenom_client'], ENT_QUOTES, 'UTF-8') ?>"
           required>

    <label>Email</label>
    <input type="email" name="email_client"
           value="<?= htmlspecialchars($donnees['email_client'], ENT_QUOTES, 'UTF-8') ?>">

    <label>Téléphone</label>
    <input type="text" name="telephone_client"
           value="<?= htmlspecialchars($donnees['telephone_client'], ENT_QUOTES, 'UTF-8') ?>">

    <label>Adresse</label>
    <input type="text" name="adresse_client"
           value="<?= htmlspecialchars($donnees['adresse_client'], ENT_QUOTES, 'UTF-8') ?>">

    <label>Code postal</label>
    <input type="text" name="code_postal_client"
           value="<?= htmlspecialchars($donnees['code_postal_client'], ENT_QUOTES, 'UTF-8') ?>">

    <label>Ville</label>
    <input type="text" name="ville_client"
           value="<?= htmlspecialchars($donnees['ville_client'], ENT_QUOTES, 'UTF-8') ?>">

    <button type="submit">Enregistrer le client</button>

    <a href="index.php?page=clients" class="btn">Annuler</a>

</form>

