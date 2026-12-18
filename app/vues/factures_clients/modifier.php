
<?php
$e = fn($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
?>

<h1>Modifier la facture <?= $e($facture['numero_facture_client']) ?></h1>

<?php if (!empty($erreur)): ?>
    <p class="message-erreur"><?= $e($erreur) ?></p>
<?php endif; ?>

<form method="POST"
      action="index.php?page=modifier_facture_client&id=<?= (int) $facture['id_facture_client'] ?>">

    <input type="hidden" name="csrf_token"
           value="<?= $e($_SESSION['csrf_token']) ?>">

    <label>Numéro de facture</label>
    <input type="text" name="numero" maxlength="50" required
           value="<?= $e($donnees['numero']) ?>">

    <label>Client</label>
    <select name="id_client" required>
        <?php foreach ($clients as $client): ?>
            <option value="<?= (int) $client['id_client'] ?>"
                <?= (string) $donnees['id_client'] === (string) $client['id_client'] ? 'selected' : '' ?>>
                <?= $e($client['nom_client'] . ' ' . $client['prenom_client']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Date d'émission</label>
    <input type="date" name="date_emission" required
           value="<?= $e($donnees['date_emission']) ?>">

    <label>Date d'échéance</label>
    <input type="date" name="date_echeance" required
           value="<?= $e($donnees['date_echeance']) ?>">

    <label>Montant HT (€)</label>
    <input type="number" name="montant_ht" min="0.01"
           max="99999999.99" step="0.01" required
           value="<?= $e($donnees['montant_ht']) ?>">

    <p>TVA appliquée : 20 %</p>

    <button type="submit">Enregistrer les modifications</button>

    <a href="index.php?page=details_facture_client&id=<?= (int) $facture['id_facture_client'] ?>">
        Annuler
    </a>
</form>
