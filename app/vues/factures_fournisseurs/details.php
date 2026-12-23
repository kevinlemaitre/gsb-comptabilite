
<div class="page-header">
    <div>
        <h1>Détails de la facture fournisseur</h1>
        <p>Facture <?= htmlspecialchars($facture['numero_facture_fournisseur']) ?></p>
    </div>

    <div>
        <a href="index.php?page=factures_fournisseurs" class="btn btn-secondary">
            Retour à la liste
        </a>

        <?php if ($facture['statut_fournisseur'] === 'BROUILLON'): ?>
            <a href="index.php?page=modifier_facture_fournisseur&id=<?= (int) $facture['id_facture_fournisseur'] ?>" class="btn btn-primary">
                Modifier
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($_SESSION['flash'])): ?>
    <div class="alert alert-<?= htmlspecialchars($_SESSION['flash']['type']) ?>">
        <?= htmlspecialchars($_SESSION['flash']['texte']) ?>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="card">
    <h2>Informations générales</h2>

    <table>
        <tbody>
            <tr>
                <th>Numéro de facture</th>
                <td><?= htmlspecialchars($facture['numero_facture_fournisseur']) ?></td>
            </tr>

            <tr>
                <th>Fournisseur</th>
                <td><?= htmlspecialchars($facture['raison_sociale']) ?></td>
            </tr>

            <tr>
                <th>SIRET</th>
                <td><?= htmlspecialchars($facture['siret'] ?? 'Non renseigné') ?></td>
            </tr>

            <tr>
                <th>Email</th>
                <td><?= htmlspecialchars($facture['email_fournisseur'] ?? 'Non renseigné') ?></td>
            </tr>

            <tr>
                <th>Téléphone</th>
                <td><?= htmlspecialchars($facture['telephone_fournisseur'] ?? 'Non renseigné') ?></td>
            </tr>

            <tr>
                <th>Adresse</th>
                <td><?= htmlspecialchars($facture['adresse_fournisseur'] ?? 'Non renseignée') ?></td>
            </tr>

            <tr>
                <th>Date d'émission</th>
                <td><?= date('d/m/Y', strtotime($facture['date_emission_fournisseur'])) ?></td>
            </tr>

            <tr>
                <th>Date d'échéance</th>
                <td><?= date('d/m/Y', strtotime($facture['date_echeance_fournisseur'])) ?></td>
            </tr>

            <tr>
                <th>Statut</th>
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
            </tr>
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Montants de la facture</h2>

    <table>
        <tbody>
            <tr>
                <th>Montant HT</th>
                <td>
                    <?= Montant::formaterDecimal($facture['montant_ht_fournisseur']) ?> €
                </td>
            </tr>

            <tr>
                <th>TVA (20 %)</th>
                <td>
                    <?= Montant::formaterDecimal($facture['montant_tva_fournisseur']) ?> €
                </td>
            </tr>

            <tr>
                <th>Montant TTC</th>
                <td>
                    <strong>
                        <?= Montant::formaterDecimal($facture['montant_ttc_fournisseur']) ?> €
                    </strong>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Écriture comptable associée</h2>

    <table>
        <tbody>
            <tr>
                <th>Numéro de pièce</th>
                <td><?= htmlspecialchars($facture['numero_piece']) ?></td>
            </tr>

            <tr>
                <th>Date d'écriture</th>
                <td><?= date('d/m/Y', strtotime($facture['date_ecriture'])) ?></td>
            </tr>

            <tr>
                <th>Libellé</th>
                <td><?= htmlspecialchars($facture['libelle_ecriture']) ?></td>
            </tr>

            <tr>
                <th>Statut de l'écriture</th>
                <td>
                    <span class="<?= $facture['statut_ecriture'] === 'VALIDE' ? 'statut-actif' : 'badge-brouillon' ?>">
                        <?= htmlspecialchars($facture['statut_ecriture']) ?>
                    </span>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Détail des lignes comptables</h2>

    <?php if (empty($lignes)): ?>

        <p>Aucune ligne comptable trouvée.</p>

    <?php else: ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Compte</th>
                        <th>Libellé</th>
                        <th>Débit</th>
                        <th>Crédit</th>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    $totalDebit = 0;
                    $totalCredit = 0;
                    ?>

                    <?php foreach ($lignes as $ligne): ?>
                        <?php
                        $debit = Montant::versCentimes((string) $ligne['montant_debit']);
                        $credit = Montant::versCentimes((string) $ligne['montant_credit']);

                        $totalDebit = Montant::ajouterCentimes($totalDebit, $debit);
                        $totalCredit = Montant::ajouterCentimes($totalCredit, $credit);
                        ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($ligne['numero_compte']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($ligne['libelle_ligne']) ?>
                            </td>

                            <td>
                                <?= Montant::formaterCentimesSansDevise($debit) ?> €
                            </td>

                            <td>
                                <?= Montant::formaterCentimesSansDevise($credit) ?> €
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

                <tfoot>
                    <tr>
                        <th colspan="2">Totaux</th>
                        <th><?= Montant::formaterCentimesSansDevise($totalDebit) ?> €</th>
                        <th><?= Montant::formaterCentimesSansDevise($totalCredit) ?> €</th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <?php if ($totalDebit === $totalCredit): ?>
            <p class="alert alert-success">
                L'écriture comptable est équilibrée.
            </p>
        <?php else: ?>
            <p class="alert alert-danger">
                Attention : l'écriture comptable présente un déséquilibre.
            </p>
        <?php endif; ?>

        <a
    href="index.php?page=export_facture_fournisseur_pdf&id=<?= (int) $facture['id_facture_fournisseur'] ?>"
    class="btn btn-primary"
    target="_blank"
>
    Télécharger la facture PDF
</a>

    <?php endif; ?>
</div>
