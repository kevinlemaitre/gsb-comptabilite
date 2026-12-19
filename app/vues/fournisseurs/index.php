<div class="page-header">
    <div>
        <h1>Gestion des fournisseurs</h1>
        <p>Retrouvez ici la liste de vos fournisseurs.</p>
    </div>
    <a href="index.php?page=creer_fournisseur" class="btn">
        + Ajouter un fournisseur
    </a>
</div>

<?php if (empty($fournisseurs)): ?>

    <p>Aucun fournisseur enregistré pour le moment.</p>

<?php else: ?>

    <table>
        <thead>
            <tr>
                <th>Raison sociale</th>
                <th>SIRET</th>
                <th>Email</th>
                <th>Téléphone</th>
                <th>Ville</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($fournisseurs as $fournisseur): ?>
                <tr>
                    <td><?= htmlspecialchars($fournisseur['raison_sociale']) ?></td>
                    <td><?= htmlspecialchars($fournisseur['siret'] ?? '') ?></td>
                    <td><?= htmlspecialchars($fournisseur['email_fournisseur'] ?? '') ?></td>
                    <td><?= htmlspecialchars($fournisseur['telephone_fournisseur'] ?? '') ?></td>
                    <td><?= htmlspecialchars($fournisseur['ville_fournisseur'] ?? '') ?></td>
                    <td>
                        <a href="index.php?page=modifier_fournisseur&id=<?= (int) $fournisseur['id_fournisseur'] ?>" class="btn">
                            Modifier
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php endif; ?>
