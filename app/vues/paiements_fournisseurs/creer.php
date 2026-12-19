
<h1>Enregistrer un paiement fournisseur</h1>

<?php if (!empty($erreur)): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($erreur) ?>
    </div>
<?php endif; ?>

<form method="POST" action="index.php?page=creer_paiement_fournisseur">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
    >

    <div class="form-group">
        <label for="id_facture_fournisseur">Facture fournisseur</label>

        <select
            name="id_facture_fournisseur"
            id="id_facture_fournisseur"
            required
        >
            <option value="">-- Sélectionner une facture --</option>

            <?php foreach ($factures as $facture): ?>
                <option
                    value="<?= (int) $facture['id_facture_fournisseur'] ?>"
                    <?= (
                        (string) ($donnees['id_facture_fournisseur'] ?? $_GET['id_facture'] ?? '')
                        === (string) $facture['id_facture_fournisseur']
                    ) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($facture['numero_facture_fournisseur']) ?>
                    -
                    <?= htmlspecialchars($facture['raison_sociale']) ?>
                    (Reste dû :
                    <?= number_format((float) $facture['reste_du'], 2, ',', ' ') ?> €)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="date_paiement">Date du paiement</label>

        <input
            type="date"
            name="date_paiement"
            id="date_paiement"
            value="<?= htmlspecialchars($donnees['date_paiement'] ?? date('Y-m-d')) ?>"
            required
        >
    </div>

    <div class="form-group">
        <label for="montant">Montant du paiement (€)</label>

        <input
            type="number"
            name="montant"
            id="montant"
            min="0.01"
            step="0.01"
            value="<?= htmlspecialchars($donnees['montant'] ?? '') ?>"
            required
        >
    </div>

    <div class="form-group">
        <label for="mode_paiement">Mode de paiement</label>

        <select name="mode_paiement" id="mode_paiement" required>
            <option value="">-- Sélectionner --</option>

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
                    value="<?= htmlspecialchars($mode) ?>"
                    <?= ($donnees['mode_paiement'] ?? '') === $mode ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($mode) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="reference_paiement">Référence du paiement (facultatif)</label>

        <input
            type="text"
            name="reference_paiement"
            id="reference_paiement"
            maxlength="100"
            value="<?= htmlspecialchars($donnees['reference_paiement'] ?? '') ?>"
        >
    </div>

    <button type="submit">Enregistrer le paiement</button>

    <a href="index.php?page=paiements_fournisseurs">
        Annuler
    </a>

</form>
