
<?php

require_once __DIR__ . '/../modeles/EcritureComptable.php';

class ConsultationJournalControlleur
{
    private EcritureComptable $ecriture;

    public function __construct(PDO $pdo)
    {
        $this->ecriture = new EcritureComptable($pdo);
    }

    public function index(): void
    {
        $lignesJournal = $this->ecriture->obtenirJournalComptable();

        $titre = 'Journal comptable';

        ob_start();
        require __DIR__ . '/../vues/ecritures/journal.php';
        $contenu = ob_get_clean();

        require __DIR__ . '/../vues/layouts/main.php';
    }
}
