<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($titre ?? 'GSB Comptabilité') ?></title>

    <link rel="stylesheet" href="/gsb-comptabilite/public/css/style.css">
</head>

<body>

    <header>
        <h1>GSB Comptabilité</h1>
        <p>Application de comptabilité générale</p>
    </header>

    <nav>
<?php if (isset($_SESSION['utilisateur'])): ?>
    <?php $roleUtilisateur = $_SESSION['utilisateur']['role'] ?? ''; ?>

    <a href="index.php?page=accueil">Accueil</a>
    <a href="index.php?page=clients">Clients</a>
    <a href="index.php?page=fournisseurs">Fournisseurs</a>

    <?php if ($roleUtilisateur === 'Administrateur'): ?>
        <a href="index.php?page=comptes">Comptes comptables</a>
    <?php endif; ?>

    <?php if (in_array($roleUtilisateur, ['Administrateur', 'Responsable financier'], true)): ?>
        <a href="index.php?page=journaux">Journaux comptables</a>
        <a href="index.php?page=exercices">Exercices comptables</a>
    <?php endif; ?>

    <?php if (in_array($roleUtilisateur, ['Administrateur', 'Comptable'], true)): ?>
        <a href="index.php?page=factures_clients">Factures clients</a>
        <a href="index.php?page=factures_fournisseurs">Factures fournisseurs</a>
    <?php endif; ?>

    <?php if (in_array($roleUtilisateur, ['Administrateur', 'Comptable', 'Responsable financier'], true)): ?>
        <a href="index.php?page=paiements_clients">Paiements clients</a>
        <a href="index.php?page=paiements_fournisseurs">Paiements fournisseurs</a>
        <a href="index.php?page=ecritures">Écritures comptables</a>
        <a href="index.php?page=journal_comptable">Journal comptable</a>
        <a href="index.php?page=grand_livre">Grand livre</a>
        <a href="index.php?page=balance">Balance générale</a>
        <a href="index.php?page=tableau_bord">Tableau de bord</a>
    <?php endif; ?>

    <?php if ($roleUtilisateur === 'Administrateur'): ?>
        <a href="index.php?page=audit">Historique des actions</a>
    <?php endif; ?>

    <p>
        Connecté en tant que :
        <?= htmlspecialchars(
            $_SESSION['utilisateur']['prenom_utilisateur'] . ' ' .
            $_SESSION['utilisateur']['nom_utilisateur']
        ) ?>
        (<?= htmlspecialchars($_SESSION['utilisateur']['role']) ?>)
    </p>

    <?php if ($roleUtilisateur === 'Administrateur'): ?>
        <a href="index.php?page=utilisateurs">
            Gestion des utilisateurs
        </a>
    <?php endif; ?>

    <form method="POST" action="index.php?page=deconnexion">
        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <button type="submit">Déconnexion</button>
    </form>

<?php else: ?>

    <a href="index.php?page=connexion">Connexion</a>

<?php endif; ?>

    </nav>

    <main>
        <?= $contenu ?>
    </main>

    <footer>
        <p>GSB Comptabilité - Projet pédagogique</p>
    </footer>

</body>
</html>