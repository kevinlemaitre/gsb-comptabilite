
<h2>Liste des clients</h2>

<?php if (!empty($messageSucces)): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($messageSucces, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<p>Retrouvez ici l'ensemble des clients enregistrés.</p>

<a href="index.php?page=creer_client" class="btn">
    + Ajouter un client
</a>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nom</th>
            <th>Prénom</th>
            <th>Email</th>
            <th>Téléphone</th>
            <th>Ville</th>
        </tr>
    </thead>

    <tbody>
        <?php if (!empty($clients)): ?>

            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= htmlspecialchars($client['id_client'] ?? 'Valeur manquante', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['nom_client'] ?? 'Valeur manquante', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['prenom_client'] ?? 'Valeur manquante', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['email_client'] ?? 'Valeur manquante', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['telephone_client'] ?? 'Valeur manquante', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['ville_client'] ?? 'Valeur manquante', ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="6">Aucun client enregistré.</td>
            </tr>

        <?php endif; ?>
    </tbody>
</table>
