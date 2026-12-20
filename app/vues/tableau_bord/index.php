
<div class="page-header">
    <h1>Tableau de bord comptable</h1>
    <p>Vue d'ensemble de la situation comptable de Galaxy Swiss Bourdin.</p>
</div>


<form method="GET" action="index.php" class="dashboard-filter">
    <input type="hidden" name="page" value="tableau_bord">

    <label for="id_exercice">Exercice comptable :</label>

    <select name="id_exercice" id="id_exercice" onchange="this.form.submit()">
        <option value="">Tous les exercices</option>

        <?php foreach ($exercices as $exercice): ?>
            <option
                value="<?= (int) $exercice['id_exercice'] ?>"
                <?= $idExercice == $exercice['id_exercice'] ? 'selected' : '' ?>
            >
                <?= htmlspecialchars($exercice['libelle_exercice']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>


<div class="dashboard-grid">

    <div class="dashboard-card">
        <h3>Chiffre d'affaires</h3>
        <p class="dashboard-value">
            <?= number_format($indicateurs['chiffre_affaires'], 2, ',', ' ') ?> €
        </p>
        <span>Compte 707</span>
    </div>

    <div class="dashboard-card">
        <h3>Total des achats</h3>
        <p class="dashboard-value">
            <?= number_format($indicateurs['total_achats'], 2, ',', ' ') ?> €
        </p>
        <span>Compte 607</span>
    </div>

    <div class="dashboard-card">
        <h3>Trésorerie comptable</h3>
        <p class="dashboard-value">
            <?= number_format($indicateurs['tresorerie'], 2, ',', ' ') ?> €
        </p>
        <span>Compte 512</span>
    </div>

    <div class="dashboard-card">
        <h3>Créances clients</h3>
        <p class="dashboard-value">
            <?= number_format($indicateurs['creances_clients'], 2, ',', ' ') ?> €
        </p>
        <span>Compte 411</span>
    </div>

    <div class="dashboard-card">
        <h3>Dettes fournisseurs</h3>
        <p class="dashboard-value">
            <?= number_format($indicateurs['dettes_fournisseurs'], 2, ',', ' ') ?> €
        </p>
        <span>Compte 401</span>
    </div>


    <div class="dashboard-card">
        <h3>Factures clients impayées</h3>
        <p class="dashboard-value">
            <?= $indicateursFactures['nombre_factures_clients'] ?>
        </p>
        <span>Factures restant à régler</span>
        <p>
            <?= number_format($indicateursFactures['reste_clients'], 2, ',', ' ') ?> €
        </p>
    </div>

    <div class="dashboard-card">
        <h3>Factures fournisseurs impayées</h3>
        <p class="dashboard-value">
            <?= $indicateursFactures['nombre_factures_fournisseurs'] ?>
        </p>
        <span>Factures restant à régler</span>
        <p>
            <?= number_format($indicateursFactures['reste_fournisseurs'], 2, ',', ' ') ?> €
        </p>
    </div>
    
</div>
