
<div class="page-header">
    <h1>Historique des actions</h1>
    <p>Consultation des événements et opérations réalisés dans GSB.</p>
</div>

<div class="card">
    <h2>Filtres</h2>

    <form method="GET" action="index.php">

        <input type="hidden" name="page" value="audit">

        <div class="form-group">
            <label for="type_action">Type d'action</label>

            <select name="type_action" id="type_action">
                <option value="">Toutes les actions</option>

                <?php foreach ($typesAutorises as $type): ?>
                    <option
                        value="<?= htmlspecialchars($type) ?>"
                        <?= $filtres['type_action'] === $type ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($type) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="entite">Entité concernée</label>

            <select name="entite" id="entite">
                <option value="">Toutes les entités</option>

                <?php foreach ($entitesAutorisees as $entite): ?>
                    <option
                        value="<?= htmlspecialchars($entite) ?>"
                        <?= $filtres['entite'] === $entite ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($entite) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="date_debut">Date de début</label>

            <input
                type="date"
                name="date_debut"
                id="date_debut"
                value="<?= htmlspecialchars($filtres['date_debut']) ?>"
            >
        </div>

        <div class="form-group">
            <label for="date_fin">Date de fin</label>

            <input
                type="date"
                name="date_fin"
                id="date_fin"
                value="<?= htmlspecialchars($filtres['date_fin']) ?>"
            >
        </div>

        <button type="submit" class="btn btn-primary">
            Filtrer
        </button>

        <a href="index.php?page=audit" class="btn btn-secondary">
            Réinitialiser
        </a>

    </form>
</div>

<div class="card">
    <h2>Événements enregistrés</h2>

    <p>
        Nombre d'événements :
        <strong><?= count($evenements) ?></strong>
    </p>

    <?php if (empty($evenements)): ?>

        <p>Aucun événement ne correspond à ces critères.</p>

    <?php else: ?>

        <div class="table-responsive">

            <table>
                <thead>
                    <tr>
                        <th>Date et heure</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>Entité</th>
                        <th>Identifiant</th>
                        <th>Anciennes / nouvelles valeurs</th>
                        <th>Adresse IP</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($evenements as $evenement): ?>

                        <?php
                        $anciennesValeurs = $evenement['anciennes_valeurs'] ?? null;
                        $nouvellesValeurs = $evenement['nouvelles_valeurs'] ?? null;

                        $anciennesDecodees = $anciennesValeurs !== null
                            ? json_decode($anciennesValeurs, true)
                            : null;
                        $anciennesAffichees = $anciennesValeurs === null
                            ? null
                            : (
                                json_last_error() === JSON_ERROR_NONE
                                    ? json_encode(
                                        $anciennesDecodees,
                                        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                                    )
                                    : $anciennesValeurs
                            );

                        $nouvellesDecodees = $nouvellesValeurs !== null
                            ? json_decode($nouvellesValeurs, true)
                            : null;
                        $nouvellesAffichees = $nouvellesValeurs === null
                            ? null
                            : (
                                json_last_error() === JSON_ERROR_NONE
                                    ? json_encode(
                                        $nouvellesDecodees,
                                        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                                    )
                                    : $nouvellesValeurs
                            );
                        ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars(
                                    date(
                                        'd/m/Y H:i:s',
                                        strtotime($evenement['date_action'])
                                    )
                                ) ?>
                            </td>

                            <td>
                                <?php
                                $nomUtilisateur = trim(
                                    ($evenement['prenom_utilisateur'] ?? '') .
                                    ' ' .
                                    ($evenement['nom_utilisateur'] ?? '')
                                );
                                ?>
                                <?= $nomUtilisateur !== ''
                                    ? htmlspecialchars($nomUtilisateur)
                                    : 'Utilisateur inconnu ou supprimé' ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($evenement['type_action']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($evenement['description_action']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $evenement['entite_concernee'] ?? '-'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    (string) ($evenement['id_entite'] ?? '-')
                                ) ?>
                            </td>

                            <td>
                                <?php if ($anciennesAffichees === null && $nouvellesAffichees === null): ?>
                                    -
                                <?php else: ?>
                                    <details>
                                        <summary>Afficher les valeurs</summary>
                                        <strong>Anciennes valeurs</strong>
                                        <pre><?= htmlspecialchars($anciennesAffichees ?? '-') ?></pre>
                                        <strong>Nouvelles valeurs</strong>
                                        <pre><?= htmlspecialchars($nouvellesAffichees ?? '-') ?></pre>
                                    </details>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $evenement['adresse_ip'] ?? '-'
                                ) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>

        </div>

    <?php endif; ?>
</div>
