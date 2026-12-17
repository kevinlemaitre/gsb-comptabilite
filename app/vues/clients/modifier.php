
<h2>Modifier un client</h2>

<p>Modifiez les informations du client ci-dessous.</p>

<?php if (!empty($erreurs)): ?>
    <div class="alert-danger">
        <strong>Des erreurs sont présentes :</strong>
        <ul>
            <?php foreach ($erreurs as $erreur): ?>
                <li><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="index.php?page=modifier_client&id=<?= (int) $id ?>">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

    <label for="nom_client">Nom *</label>
    <input type="text" id="nom_client" name="nom_client"
           value="<?= htmlspecialchars($donnees['nom_client'], ENT_QUOTES, 'UTF-8') ?>" required>

    <label for="prenom_client">Prénom *</label>
    <input type="text" id="prenom_client" name="prenom_client"
           value="<?= htmlspecialchars($donnees['prenom_client'], ENT_QUOTES, 'UTF-8') ?>" required>

    <label for="email_client">Adresse email</label>
    <input type="email" id="email_client" name="email_client"
           value="<?= htmlspecialchars($donnees['email_client'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <label for="telephone_client">Téléphone</label>
    <input type="text" id="telephone_client" name="telephone_client"
           value="<?= htmlspecialchars($donnees['telephone_client'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <label for="adresse_client">Adresse</label>
    <input type="text" id="adresse_client" name="adresse_client"
           value="<?= htmlspecialchars($donnees['adresse_client'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <label for="code_postal_client">Code postal</label>
    <input type="text" id="code_postal_client" name="code_postal_client"
           value="<?= htmlspecialchars($donnees['code_postal_client'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <label for="ville_client">Ville</label>
    <input type="text" id="ville_client" name="ville_client"
           value="<?= htmlspecialchars($donnees['ville_client'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <button type="submit" class="btn">Enregistrer les modifications</button>

    <a href="index.php?page=clients" class="btn">Annuler</a>

</form>
