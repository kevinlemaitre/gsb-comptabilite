
<div class="page-header">
    <div>
        <h1>Factures fournisseurs</h1>
        <p>Gestion des factures d'achat de l'entreprise.</p>
    </div>

    <a href="index.php?page=creer_facture_fournisseur" class="btn btn-primary">
        + Nouvelle facture
    </a>
</div>

<?php if (!empty($_SESSION['flash'])): ?>
    <div class="alert alert-<?= htmlspecialchars($_SESSION['flash']['type']) ?>">
        <?= htmlspecialchars($_SESSION['flash']['texte']) ?>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="card">
    <form method="GET" action="index.php" class="form-recherche">
        <input type="hidden" name="page" value="factures_fournisseurs">

        <input
            type="text"
            name="recherche"
            placeholder="Numéro de facture ou fournisseur..."
            value="<?= htmlspecialchars($recherche ?? '') ?>"
        >

        <select name="statut">
            <option value="">Tous les statuts</option>
            <option value="BROUILLON" <?= ($statut ?? '') === 'BROUILLON' ? 'selected' : '' ?>>
                Brouillon
            </option>
            <option value="EN_ATTENTE" <?= ($statut ?? '') === 'EN_ATTENTE' ? 'selected' : '' ?>>
                En attente de règlement
            </option>
            <option value="PAYEE" <?= ($statut ?? '') === 'PAYEE' ? 'selected' : '' ?>>
                Payée
            </option>
            <option value="ANNULEE" <?= ($statut ?? '') === 'ANNULEE' ? 'selected' : '' ?>>
                Annulée
            </option>
        </select>

        <button type="submit" class="btn btn-primary">
            Rechercher
        </button>

        <a href="index.php?page=factures_fournisseurs" class="btn btn-secondary">
            Réinitialiser
        </a>
    </form>
</div>

<div class="card">
    <h2>Liste des factures</h2>

    <?php if (empty($factures)): ?>

        <p>Aucune facture fournisseur trouvée.</p>

    <?php else: ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Numéro</th>
                        <th>Fournisseur</th>
                        <th>Date d'émission</th>
                        <th>Échéance</th>
                        <th>Montant TTC</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($factures as $facture): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($facture['numero_facture_fournisseur']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($facture['raison_sociale']) ?>
                            </td>

                            <td>
                                <?= date('d/m/Y', strtotime($facture['date_emission_fournisseur'])) ?>
                            </td>

                            <td>
                                <?= date('d/m/Y', strtotime($facture['date_echeance_fournisseur'])) ?>
                            </td>

                            <td>
                                <?= Montant::formaterDecimal($facture['montant_ttc_fournisseur']) ?> €
                            </td>

                            <td>
                                <?php
                                $classeStatut = match ($facture['statut_fournisseur']) {
                                    'EN_ATTENTE' => 'badge-validee',
                                    'PAYEE' => 'badge-payee',
                                    'ANNULEE' => 'badge-annulee',
                                    default => 'badge-brouillon',
                                };
                                ?>
                                <span class="<?= $classeStatut ?>">
                                    <?= htmlspecialchars($facture['statut_fournisseur']) ?>
                                </span>
                            </td>

                            <td>
                                <a href="index.php?page=details_facture_fournisseur&id=<?= (int) $facture['id_facture_fournisseur'] ?>" class="btn btn-sm">
                                    Détails
                                </a>

                                <?php if ($facture['statut_fournisseur'] === 'BROUILLON'): ?>
                                    |
                                    <a href="index.php?page=modifier_facture_fournisseur&id=<?= (int) $facture['id_facture_fournisseur'] ?>" class="btn btn-secondary btn-sm">
                                        Modifier
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</div>
