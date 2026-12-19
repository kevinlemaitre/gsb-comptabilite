
<h1>Plan Comptable Général</h1>

<a href="index.php?page=creer_compte" class="btn btn-primary">
    + Nouveau compte
</a>

<form method="GET" action="index.php" class="filtre-clients">

    <input type="hidden" name="page" value="comptes">

    <label for="classe">Classe comptable :</label>

    <select name="classe" id="classe">
        <option value="">Toutes les classes</option>

        <?php for ($i = 1; $i <= 7; $i++): ?>
            <option value="<?= $i ?>"
                <?= (string) $classe === (string) $i ? 'selected' : '' ?>>
                Classe <?= $i ?>
            </option>
        <?php endfor; ?>
    </select>

    <label for="recherche">Recherche :</label>

    <input
        type="text"
        name="recherche"
        id="recherche"
        placeholder="Numéro ou libellé..."
        value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>"
    >

    <button type="submit">Rechercher</button>

    <a href="index.php?page=comptes">Réinitialiser</a>

</form>

<?php if (empty($comptes)): ?>

    <p>Aucun compte comptable trouvé.</p>

<?php else: ?>

    <table>
        <thead>
            <tr>
                <th>Numéro</th>
                <th>Libellé</th>
                <th>Classe</th>
                <th>Compte parent</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            
<?php foreach ($comptes as $compte): ?>
    <tr>
        <td><?= htmlspecialchars($compte['numero_compte']) ?></td>
        <td><?= htmlspecialchars($compte['libelle_compte']) ?></td>
        <td><?= (int) $compte['classe'] ?></td>
        <td><?= htmlspecialchars($compte['compte_parent'] ?? '') ?></td>
        <td>
            <span class="<?= $compte['actif_compte'] ? 'statut-actif' : 'statut-inactif' ?>">
                <?= $compte['actif_compte'] ? 'Actif' : 'Inactif' ?>
            </span>
        </td>
        
<td>
    <a href="index.php?page=modifier_compte&id=<?= (int) $compte['id_compte'] ?>"
       class="btn btn-primary">
        Modifier
    </a>

    <form method="POST" action="index.php?page=changer_statut_compte"
          style="display: inline;">

        <input type="hidden" name="id"
               value="<?= (int) $compte['id_compte'] ?>">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <button type="submit"
                class="btn <?= $compte['actif_compte'] ? 'btn-danger' : 'btn-success' ?>">
            <?= $compte['actif_compte'] ? 'Désactiver' : 'Réactiver' ?>
        </button>
    </form>
</td>

    </tr>
<?php endforeach; ?>

        </tbody>
    </table>

<?php endif; ?>
