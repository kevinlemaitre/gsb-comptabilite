<?php

class AccueilControlleur
{
    public function index()
    {
        $titre = 'Accueil';

        ob_start();

        require_once __DIR__ . '/../vues/accueil/index.php';

        $contenu = ob_get_clean();

        require_once __DIR__ . '/../vues/layouts/main.php';
    }
}