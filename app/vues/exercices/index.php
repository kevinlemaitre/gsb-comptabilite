
<h2>Exercices comptables</h2>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-<?= htmlspecialchars($_SESSION['message']['type']) ?>">
        <?= htmlspecialchars($_SESSION['message']['texte']) ?>
    </div>
    <?php unset($_SESSION['message']); ?>
<?php endif; ?>

<?php if (($_SESSION['utilisateur']['role'] ?? '') === 'Administrateur'): ?>
    <a href="index.php?page=creer_exercice" class="btn btn-primary">
        Nouvel exercice
    </a>
<?php endif; ?>

<form method="GET" action="index.php">
    <input type="hidden" name="page" value="exercices">

    <input
        type="text"
        name="recherche"
        placeholder="Rechercher un exercice..."
        value="<?= htmlspecialchars($recherche) ?>"
    >

    <button type="submit">Rechercher</button>
    <a href="index.php?page=exercices">Réinitialiser</a>
</form>

<table>
    <thead>
        <tr>
            <th>Libellé</th>
            <th>Date de début</th>
            <th>Date de fin</th>
            <th>Statut</th>
            <th>Date de clôture</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>
        <?php if (empty($exercices)): ?>
            <tr>
                <td colspan="6">Aucun exercice trouvé.</td>
            </tr>
        <?php else: ?>

            <?php foreach ($exercices as $exercice): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($exercice['libelle_exercice']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($exercice['date_debut']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($exercice['date_fin']) ?>
                    </td>

                    <td>
                        <?php
                        $classeStatutExercice = match ($exercice['statut_exercice']) {
                            'OUVERT' => 'statut-actif',
                            'INACTIF' => 'statut-inactif',
                            'CLOTURE' => 'badge-cloturee',
                            default => 'badge-brouillon',
                        };
                        ?>
                        <span class="<?= $classeStatutExercice ?>">
                            <?= htmlspecialchars($exercice['statut_exercice']) ?>
                        </span>
                    </td>

                    <td>
                        <?= htmlspecialchars($exercice['date_cloture'] ?? '-') ?>
                    </td>

                    <td>
                        <?php if (($_SESSION['utilisateur']['role'] ?? '') !== 'Administrateur'): ?>
                            Consultation seule
                        <?php elseif ($exercice['statut_exercice'] !== 'CLOTURE'): ?>

                            <a
                                href="index.php?page=modifier_exercice&id=<?= (int) $exercice['id_exercice'] ?>"
                                class="btn btn-primary"
                            >
                                Modifier
                            </a>

                            <form
                                method="POST"
                                action="index.php?page=changer_statut_exercice"
                                style="display:inline;"
                            >
                                <input type="hidden" name="id"
                                    value="<?= (int) $exercice['id_exercice'] ?>">

                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="statut"
                                    value="<?= $exercice['statut_exercice'] === 'OUVERT' ? 'INACTIF' : 'OUVERT' ?>">

                                <button type="submit" class="<?= $exercice['statut_exercice'] === 'OUVERT' ? 'btn-desactiver' : 'btn-activer' ?>">
                                    <?= $exercice['statut_exercice'] === 'OUVERT' ? 'Désactiver' : 'Réactiver' ?>
                                </button>
                            </form>

                            <?php if ($exercice['statut_exercice'] === 'OUVERT'): ?>
                                <form
                                    method="POST"
                                    action="index.php?page=cloturer_exercice"
                                    style="display:inline;"
                                    onsubmit="return confirm('Attention : cette clôture sera définitive. Continuer ?');"
                                >
                                    <input type="hidden" name="id"
                                        value="<?= (int) $exercice['id_exercice'] ?>">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <button type="submit" class="btn btn-danger">
                                        Clôturer
                                    </button>
                                </form>
                            <?php endif; ?>

                        <?php else: ?>
                            <span>Exercice clôturé</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

        <?php endif; ?>
    </tbody>
</table>
