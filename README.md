GSB Comptabilité générale d'entreprise

Application web pédagogique de comptabilité générale développée en
PHP et MySQL dans le cadre d'un projet de portfolio. Elle a pour
objectif de mettre en pratique les principes de la comptabilité générale
française et du Plan comptable général (PCG).

État du projet : développement en cours. Les modules de gestion
des tiers, factures, paiements et écritures comptables sont déjà
développés.
Le journal comptable (consultation), le grand livre, la
balance, le tableau de bord, les exports PDF et l'audit sont disponibles,
avec des améliorations de sécurité et des tests fonctionnels restant à
effectuer.

Objectifs :
- Gérer les clients et les fournisseurs.
- Enregistrer les factures clients et fournisseurs.
- Suivre les règlements, y compris les paiements partiels.
- Utiliser un référentiel de comptes inspiré du PCG.
- Générer les écritures comptables associées aux factures et aux paiements.
- Contrôler l'équilibre des écritures (total débit = total crédit).
- Valider les écritures et protéger les écritures validées contre les modifications et suppressions.
- Préparer la consultation des opérations par journal et par compte.

Technologies :
- PHP 8.4
- MySQL
- PDO pour l'accès à la base de données
- HTML / CSS
- JavaScript (selon les besoins de l'interface)
- WampServer pour l'environnement local
- phpMyAdmin pour l'administration de la base de données
- Architecture MVC (Modèle, Vue, Contrôleur)

Fonctionnalités développées :

Gestion des utilisateurs et authentification :
- Connexion et déconnexion.
- Gestion des rôles : Administrateur, Comptable et Responsable financier.
- Protection des formulaires avec jeton CSRF.
- Contrôle des accès aux routes selon les rôles.
- Conservation d'au moins un administrateur actif.
- Invalidation des sessions lors d'une désactivation ou d'un changement de rôle ou de mot de passe.

Référentiels comptables :
- Gestion des comptes comptables : création, consultation, modification et activation/désactivation.
- Gestion des journaux comptables.
- Gestion des exercices comptables.

Facturation et règlements :
- Gestion des factures clients.
- Gestion des factures fournisseurs.
- Génération d'une écriture comptable lors de la création d'une facture.
- Enregistrement des paiements clients et fournisseurs.
- Gestion des règlements partiels et calcul du reste à payer.
- Calcul des montants en centimes entiers, sans calcul financier en `float`.
- Mise à jour du statut d'une facture après validation de ses écritures et paiements.

Écritures comptables :
- Consultation des écritures et de leurs lignes.
- Affichage des montants au débit et au crédit.
- Contrôle exact d'au moins deux lignes, de l'exclusivité débit/crédit et de l'équilibre.
- Validation des écritures brouillon.
- Contrôles sur le journal, l'exercice, la période et les comptes utilisés.
- Contrôle de l'unicité des numéros de pièce dans chaque journal.
- Clôture refusée en présence d'écritures non validées ou non conformes, ou de statuts de factures incohérents.
- Contrepassation d'une écriture validée par création d'une écriture inverse en brouillon; l'écriture d'origine reste inchangée et la contrepassation doit être validée séparément.
- Une facture ne peut être contrepassée qu'après contrepassation de ses paiements actifs.
- Déclencheurs SQL empêchant l'ajout, la modification ou la suppression de lignes d'une écriture validée, ainsi que la modification ou la suppression d'une écriture validée.

Historique d'audit :
- Consultation des événements par un administrateur, avec filtres par action, entité et dates.
- Enregistrement de l'utilisateur, de l'adresse IP et des valeurs avant/après pour les principales opérations.
- Les écritures métier auditées sont annulées si leur événement d'audit ne peut pas être enregistré.
- L'application ne propose pas de route de modification ou de suppression des événements ; cela ne protège toutefois pas contre un accès direct à la base de données.

Principes comptables illustrés :
L'application utilise notamment les comptes suivants, selon les
opérations :

Compte   Libellé
401      Fournisseurs
411      Clients
44566    TVA déductible sur autres biens et services
44571    TVA collectée
512      Banques
607      Achats de marchandises
707      Ventes de marchandises

Exemples de schémas comptables :

Facture client -- vente de 1 000 € HT avec 200 € de TVA :

Compte                                  Débit       Crédit
411 -- Clients                          1 200 €
707 -- Ventes de marchandises                       1 000 €
44571 -- TVA collectée                                200 €
Total                                   1 200 €     1 200 €

Règlement client encaissement de 500 € :

Compte                 Débit      Crédit
512 -- Banques         500 €
411 -- Clients                    500 €
Total                  500 €      500 €

Ces exemples sont pédagogiques et ne constituent pas une validation
réglementaire ou fiscale de l'application.

Architecture du projet :
gsb-comptabilite/
├── app/
│   ├── controlleurs/
│   ├── modeles/
│   └── vues/
│       ├── layouts/
│       ├── comptes/
│       ├── ecritures/
│       └── ...
├── config/
│   └── database.php
└── public/
    ├── css/
    │   └── style.css
    └── index.php

- app/modeles/ : accès aux données et traitements métier.
- app/controlleurs/ : réception des actions et coordination des modèles et des vues.
- app/vues/ : interfaces HTML.
- app/vues/layouts/ : structure commune des pages.
- config/database.php : configuration de la connexion PDO.
- public/index.php : point d'entrée de l'application et routage.

L'arborescence est susceptible d'évoluer au fil du développement.
Installation en local :
Prérequis :
- Windows
- WampServer avec PHP et MySQL
- Un navigateur web
- phpMyAdmin
- Un éditeur de code (par exemple Visual Studio Code)

Étapes :
1. Cloner ou copier le projet dans le répertoire web de WampServer :
   C:\wamp64\www\gsb-comptabilite
2. Démarrer les services Apache et MySQL depuis WampServer.
3. Créer une base de données nommée gsb_comptabilite dans phpMyAdmin.
4. Importer le script SQL de création et d'initialisation de la base de
   données, s'il est fourni avec le projet.
5. Configurer les paramètres de connexion dans config/database.php
   selon l'environnement local.
6. Ouvrir l'application dans le navigateur :
   http://localhost/gsb-comptabilite/public/

Le script SQL complet et les identifiants de connexion ne sont pas
inclus dans ce README. Il faut utiliser les fichiers et paramètres
correspondant à la version du projet.

Sécurité et limites :
Le projet met en œuvre plusieurs mécanismes de sécurité applicative :
requêtes préparées via PDO, jetons CSRF, contrôle des rôles et
protections SQL sur les écritures validées.

Les autorisations sont contrôlées côté serveur pour chaque route et les
requêtes POST sont protégées par le jeton CSRF. Les comptes déjà référencés
par des lignes comptables ne peuvent plus être modifiés; seuls les comptes
actifs sont sélectionnés lors de la création ou modification d'une écriture.
La désactivation d'un utilisateur invalide sa session lors de sa prochaine
requête.

Les contrôles d'équilibre, de montants et de numéros de pièce sont exécutés
dans les modèles applicatifs. Le script de schéma n'étant pas fourni dans ce
dépôt, l'unicité des pièces et les règles monétaires ne sont pas accompagnées
de contraintes SQL vérifiables ici; une migration adaptée au schéma réel est
recommandée pour renforcer ces garanties contre les écritures directes en base.

Pour renforcer l'intégrité de l'audit en production, le compte MySQL utilisé
par l'application devrait avoir uniquement les droits SELECT et INSERT sur
HISTORIQUE_AUDIT. Une protection contre un administrateur de base de données
ou une compromission de ce compte nécessite aussi une copie indépendante
append-only ou un mécanisme d'intégrité vérifiable (par exemple une chaîne
de hachage), qui n'est pas configuré dans ce dépôt.

Il s'agit d'une application pédagogique de portfolio. Elle n'est pas
présentée comme un logiciel comptable certifié et ne doit pas être
utilisée pour tenir la comptabilité réelle d'une entreprise sans audit,
validation métier, contrôles réglementaires et sécurisation
supplémentaires.

Auteur :
Projet personnel de formation et de portfolio -- développement PHP /
MySQL et apprentissage de la comptabilité générale française.