
<?php

require_once __DIR__ . '/../modeles/Client.php';

class ClientControlleur
{
    private Client $client;

    public function __construct(PDO $pdo)
    {
        $this->client = new Client($pdo);
    }

    public function index()
    {
        $titre = 'Liste des clients';

        // Récupération de tous les clients
        $clients = $this->client->obtenirTous();

        ob_start();

        require __DIR__ . '/../vues/clients/index.php';

        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }
}
