
<div class="page-header">
    <div>
        <h1>Modifier une facture fournisseur</h1>
        <p>Modification de la facture <?= htmlspecialchars($facture['numero_facture_fournisseur']) ?>.</p>
    </div>

    <a href="index.php?page=details_facture_fournisseur&id=<?= (int) $facture['id_facture_fournisseur'] ?>" class="btn btn-secondary">
        Retour
    </a>
</div>

<?php if (!empty($erreur)): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($erreur) ?>
    </div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="index.php?page=modifier_facture_fournisseur&id=<?= (int) $facture['id_facture_fournisseur'] ?>">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <div class="form-group">
            <label for="numero">Numéro de facture *</label>
            <input
                type="text"
                id="numero"
                name="numero"
                maxlength="50"
                value="<?= htmlspecialchars($donnees['numero'] ?? '') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="id_fournisseur">Fournisseur *</label>
            <select id="id_fournisseur" name="id_fournisseur" required>
                <option value="">Sélectionner un fournisseur</option>

                <?php foreach ($fournisseurs as $fournisseur): ?>
                    <option
                        value="<?= (int) $fournisseur['id_fournisseur'] ?>"
                        <?= (string) ($donnees['id_fournisseur'] ?? '') === (string) $fournisseur['id_fournisseur'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($fournisseur['raison_sociale']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="date_emission">Date d'émission *</label>
            <input
                type="date"
                id="date_emission"
                name="date_emission"
                value="<?= htmlspecialchars($donnees['date_emission'] ?? '') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="date_echeance">Date d'échéance *</label>
            <input
                type="date"
                id="date_echeance"
                name="date_echeance"
                value="<?= htmlspecialchars($donnees['date_echeance'] ?? '') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="montant_ht">Montant hors taxes (€) *</label>
            <input
                type="number"
                id="montant_ht"
                name="montant_ht"
                min="0.01"
                max="99999999.99"
                step="0.01"
                value="<?= htmlspecialchars($donnees['montant_ht'] ?? '') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Taux de TVA</label>
            <input type="text" value="<?= (int) $tauxTVA ?> %" readonly>
        </div>

        <div class="form-group">
            <label>Montant TVA (€)</label>
            <input type="text" id="montant_tva" value="0,00 €" readonly>
        </div>

        <div class="form-group">
            <label>Montant TTC (€)</label>
            <input type="text" id="montant_ttc" value="0,00 €" readonly>
        </div>

        <button type="submit" class="btn btn-primary">
            Enregistrer les modifications
        </button>

        <a href="index.php?page=details_facture_fournisseur&id=<?= (int) $facture['id_facture_fournisseur'] ?>" class="btn btn-secondary">
            Annuler
        </a>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const montantHT = document.getElementById('montant_ht');
    const montantTVA = document.getElementById('montant_tva');
    const montantTTC = document.getElementById('montant_ttc');

    const tauxTVA = 20n;

    function convertirEnCentimes(valeur) {
        const montant = valeur.trim().replace(',', '.');

        if (!/^\d+(?:\.\d{0,2})?$/.test(montant)) {
            return 0n;
        }

        const parties = montant.split('.');
        const unites = BigInt(parties[0]);
        const centimes = BigInt(((parties[1] || '') + '00').slice(0, 2));
        return unites * 100n + centimes;
    }

    function formaterCentimes(centimes) {
        const unites = (centimes / 100n).toString()
            .replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        const decimals = (centimes % 100n).toString().padStart(2, '0');
        return unites + ',' + decimals + ' €';
    }

    function calculerMontants() {
        const ht = convertirEnCentimes(montantHT.value);
        const tva = (ht * tauxTVA + 50n) / 100n;
        const ttc = ht + tva;

        montantTVA.value = formaterCentimes(tva);
        montantTTC.value = formaterCentimes(ttc);
    }

    montantHT.addEventListener('input', calculerMontants);

    calculerMontants();
});
</script>
