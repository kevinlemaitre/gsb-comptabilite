
<h2>Gestion des utilisateurs</h2>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-<?= htmlspecialchars($_SESSION['message']['type']) ?>">
        <?= htmlspecialchars($_SESSION['message']['texte']) ?>
    </div>
    <?php unset($_SESSION['message']); ?>
<?php endif; ?>

<a href="index.php?page=creer_utilisateur" class="btn btn-primary">
    Nouvel utilisateur
</a>

<form method="GET" action="index.php">
    <input type="hidden" name="page" value="utilisateurs">

    <input type="text" name="recherche"
        placeholder="Rechercher un utilisateur..."
        value="<?= htmlspecialchars($recherche) ?>">

    <button type="submit">Rechercher</button>

    <a href="index.php?page=utilisateurs">Réinitialiser</a>
</form>

<table>
    <thead>
        <tr>
            <th>Nom</th>
            <th>Prénom</th>
            <th>E-mail</th>
            <th>Rôle</th>
            <th>Date de création</th>
            <th>Statut</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>
        <?php if (empty($utilisateurs)): ?>
            <tr>
                <td colspan="7">Aucun utilisateur trouvé.</td>
            </tr>
        <?php else: ?>

            <?php foreach ($utilisateurs as $utilisateur): ?>
                <tr>
                    <td><?= htmlspecialchars($utilisateur['nom_utilisateur']) ?></td>

                    <td><?= htmlspecialchars($utilisateur['prenom_utilisateur']) ?></td>

                    <td><?= htmlspecialchars($utilisateur['email_utilisateur']) ?></td>

                    <td><?= htmlspecialchars($utilisateur['role']) ?></td>

                    <td><?= htmlspecialchars($utilisateur['date_creation']) ?></td>

                    <td>
                        <span class="<?= $utilisateur['actif_utilisateur'] ? 'statut-actif' : 'statut-inactif' ?>">
                            <?= $utilisateur['actif_utilisateur'] ? 'Actif' : 'Inactif' ?>
                        </span>
                    </td>

                    <td>
                        <a class="btn btn-primary"
                            href="index.php?page=modifier_utilisateur&id=<?= (int) $utilisateur['id_utilisateur'] ?>">
                            Modifier
                        </a>

                        <form method="POST"
                            action="index.php?page=changer_statut_utilisateur"
                            style="display:inline;">

                            <input type="hidden" name="id"
                                value="<?= (int) $utilisateur['id_utilisateur'] ?>">

                            <input type="hidden" name="csrf_token"
                                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <button type="submit"
                                class="btn <?= $utilisateur['actif_utilisateur'] ? 'btn-danger' : 'btn-success' ?>">
                                <?= $utilisateur['actif_utilisateur'] ? 'Désactiver' : 'Réactiver' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>

        <?php endif; ?>
    </tbody>
</table>
