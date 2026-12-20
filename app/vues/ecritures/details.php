
<div class="container">

    <h1>Détail de l'écriture comptable</h1>

    <p>
        <a href="index.php?page=ecritures">
            ← Retour aux écritures
        </a>
    </p>

    <section class="card">
        <h2>Informations générales</h2>

        <p>
            <strong>Numéro de pièce :</strong>
            <?= htmlspecialchars($ecriture['numero_piece']) ?>
        </p>

        <p>
            <strong>Date :</strong>
            <?= htmlspecialchars(date('d/m/Y', strtotime($ecriture['date_ecriture']))) ?>
        </p>

        <p>
            <strong>Libellé :</strong>
            <?= htmlspecialchars($ecriture['libelle_ecriture']) ?>
        </p>

        <p>
            <strong>Journal :</strong>
            <?= htmlspecialchars($ecriture['code_journal'] . ' - ' . $ecriture['libelle_journal']) ?>
        </p>

        <p>
            <strong>Exercice :</strong>
            <?= htmlspecialchars(date('d/m/Y', strtotime($ecriture['date_debut']))) ?>
            au
            <?= htmlspecialchars(date('d/m/Y', strtotime($ecriture['date_fin']))) ?>
        </p>

        <p>
            <strong>Statut :</strong>
            <span class="<?= $ecriture['statut_ecriture'] === 'VALIDE' ? 'statut-actif' : 'badge-brouillon' ?>">
                <?= htmlspecialchars($ecriture['statut_ecriture']) ?>
            </span>
        </p>

        <p>
            <strong>Saisie par :</strong>
            <?= htmlspecialchars(
                trim(($ecriture['prenom_utilisateur'] ?? '') . ' ' . ($ecriture['nom_utilisateur'] ?? ''))
                ?: 'Non renseigné'
            ) ?>
        </p>
    </section>

    <section class="card">
        <h2>Lignes comptables</h2>

        <?php if (empty($lignes)): ?>
            <p>Aucune ligne comptable enregistrée.</p>
        <?php else: ?>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Compte</th>
                            <th>Libellé du compte</th>
                            <th>Libellé de la ligne</th>
                            <th>Débit</th>
                            <th>Crédit</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($lignes as $ligne): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($ligne['numero_compte']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne['libelle_compte']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne['libelle_ligne']) ?>
                                </td>

                                <td>
                                    <?= number_format((float) $ligne['montant_debit'], 2, ',', ' ') ?> €
                                </td>

                                <td>
                                    <?= number_format((float) $ligne['montant_credit'], 2, ',', ' ') ?> €
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                    <tfoot>
                        <tr>
                            <th colspan="3">Totaux</th>

                            <th>
                                <?= number_format((float) $totaux['total_debit'], 2, ',', ' ') ?> €
                            </th>

                            <th>
                                <?= number_format((float) $totaux['total_credit'], 2, ',', ' ') ?> €
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>

        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Équilibre comptable</h2>

        <?php if ($estEquilibree && !empty($lignes)): ?>
            <p class="text-success">
                ✔ Écriture équilibrée : le total débit est égal au total crédit.
            </p>
        <?php else: ?>
            <p class="text-danger">
                ✘ Écriture non équilibrée ou sans lignes comptables.
            </p>
        <?php endif; ?>
    </section>

    <?php if (
    $ecriture['statut_ecriture'] === 'BROUILLON'
    && $estEquilibree
    && in_array($_SESSION['utilisateur']['role'] ?? '', ['Administrateur', 'Comptable'], true)
): ?>

    <form method="POST" action="index.php?page=valider_ecriture"
          onsubmit="return confirm('Confirmer la validation définitive de cette écriture ?');">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <input
            type="hidden"
            name="id_ecriture"
            value="<?= (int) $ecriture['id_ecriture'] ?>"
        >

        <button type="submit" class="btn btn-success">
            Valider l'écriture
        </button>

    </form>

<?php endif; ?>

</div>
