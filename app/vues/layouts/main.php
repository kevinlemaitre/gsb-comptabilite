<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($titre ?? 'GSB Comptabilité') ?></title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <header>
        <h1>GSB Comptabilité</h1>
        <p>Application de comptabilité générale</p>
    </header>

    <nav>
    <a href="index.php?page=accueil">Accueil</a>
    <a href="index.php?page=clients">Clients</a>
    <a href="index.php?page=fournisseurs">Fournisseurs</a>
    <a href="index.php?page=comptes">Comptes comptables</a>
    <a href="index.php?page=journaux">Journaux comptables</a>
    <a href="index.php?page=exercices">Exercices comptables</a>
    <a href="#">Factures</a>
    <a href="#">Comptabilité</a>
    </nav>

    <main>
        <?= $contenu ?>
    </main>

    <footer>
        <p>GSB Comptabilité - Projet pédagogique</p>
    </footer>

</body>
</html>