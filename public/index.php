
<?php

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../app/controlleurs/AccueilControlleur.php';

$controller = new AccueilControlleur();

$controller->index();

