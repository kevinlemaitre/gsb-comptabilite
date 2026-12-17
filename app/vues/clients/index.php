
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
            <th>Statut</th>
            <th>Actions</th>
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
                    <td><?php if ($client['actif_client']): ?><span class="statut-actif">Actif</span><?php else: ?><span class="statut-inactif">Inactif</span><?php endif; ?></td>
                    <td>
                        <a href="index.php?page=modifier_client&id=<?= (int) $client['id_client'] ?> "class="btn">Modifier</a>
                        <?php if ($client['actif_client']): ?>

    <form method="POST"
          action="index.php?page=desactiver_client&id=<?= (int) $client['id_client'] ?>"
          onsubmit="return confirm('Voulez-vous vraiment désactiver ce client ?');">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <button type="submit" class="btn-desactiver">
            Désactiver
        </button>
    </form>

<?php else: ?>

    <form method="POST"
          action="index.php?page=activer_client&id=<?= (int) $client['id_client'] ?>"
          onsubmit="return confirm('Voulez-vous réactiver ce client ?');">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <button type="submit" class="btn-activer">
            Activer
        </button>
    </form>

<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="6">Aucun client enregistré.</td>
            </tr>

        <?php endif; ?>
    </tbody>
</table>
