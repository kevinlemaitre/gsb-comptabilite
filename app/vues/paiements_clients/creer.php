
<div class="page-header">
    <div>
        <h1>Nouveau paiement client</h1>
        <p>Enregistrer un règlement total ou partiel.</p>
    </div>

    <a href="index.php?page=paiements_clients" class="btn btn-secondary">
        Retour
    </a>
</div>

<?php if (!empty($erreur)): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2>Informations du paiement</h2>
    </div>

    <div class="card-body">
        <form method="POST" action="index.php?page=creer_paiement_client">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <div class="form-group">
                <label for="id_facture_client">Facture client *</label>

                <select
                    name="id_facture_client"
                    id="id_facture_client"
                    class="form-control"
                    required
                >
                    <option value="">Sélectionner une facture</option>

                    <?php foreach ($factures as $facture): ?>
                        <option
                            value="<?= (int) $facture['id_facture_client'] ?>"
                            <?= (string) ($donnees['id_facture_client'] ?? $_GET['id_facture'] ?? '') === (string) $facture['id_facture_client'] ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($facture['numero_facture_client'], ENT_QUOTES, 'UTF-8') ?>
                            -
                            <?= htmlspecialchars($facture['nom_client'], ENT_QUOTES, 'UTF-8') ?>
                            (Reste dû :
                            <?= number_format((float) $facture['reste_du'], 2, ',', ' ') ?> €)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="date_paiement">Date du paiement *</label>

                <input
                    type="date"
                    name="date_paiement"
                    id="date_paiement"
                    class="form-control"
                    value="<?= htmlspecialchars($donnees['date_paiement'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="montant">Montant payé (€) *</label>

                <input
                    type="number"
                    name="montant"
                    id="montant"
                    class="form-control"
                    min="0.01"
                    max="99999999.99"
                    step="0.01"
                    value="<?= htmlspecialchars($donnees['montant'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="mode_paiement">Mode de paiement *</label>

                <select
                    name="mode_paiement"
                    id="mode_paiement"
                    class="form-control"
                    required
                >
                    <option value="">Sélectionner un mode</option>

                    <?php
                    $modes = [
                        'Virement bancaire',
                        'Carte bancaire',
                        'Chèque',
                        'Espèces',
                        'Prélèvement'
                    ];
                    ?>

                    <?php foreach ($modes as $mode): ?>
                        <option
                            value="<?= htmlspecialchars($mode, ENT_QUOTES, 'UTF-8') ?>"
                            <?= ($donnees['mode_paiement'] ?? '') === $mode ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($mode, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="reference_paiement">Référence du paiement</label>

                <input
                    type="text"
                    name="reference_paiement"
                    id="reference_paiement"
                    class="form-control"
                    maxlength="100"
                    value="<?= htmlspecialchars($donnees['reference_paiement'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Exemple : REF-VIR-2026-001"
                >
            </div>

            <p class="form-text">
                Le paiement générera automatiquement une écriture comptable
                dans le journal de banque (BQ).
            </p>

            <button type="submit" class="btn btn-primary">
                Enregistrer le paiement
            </button>

        </form>
    </div>
</div>
