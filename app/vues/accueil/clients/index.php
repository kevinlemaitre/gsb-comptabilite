
<h2>Liste des clients</h2>

<p>Retrouvez ici l'ensemble des clients enregistrés.</p>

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
                    <td><?= htmlspecialchars($client['id_client']) ?></td>
                    <td><?= htmlspecialchars($client['nom_client']) ?></td>
                    <td><?= htmlspecialchars($client['prenom_client']) ?></td>
                    <td><?= htmlspecialchars($client['email_client']) ?></td>
                    <td><?= htmlspecialchars($client['telephone_client']) ?></td>
                    <td><?= htmlspecialchars($client['ville_client']) ?></td>
                </tr>
            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="6">Aucun client enregistré.</td>
            </tr>

        <?php endif; ?>
    </tbody>
</table>
