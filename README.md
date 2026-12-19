GSB Comptabilité générale d'entreprise

Application web pédagogique de comptabilité générale développée en
PHP et MySQL dans le cadre d'un projet de portfolio. Elle a pour
objectif de mettre en pratique les principes de la comptabilité générale
française et du Plan comptable général (PCG).

État du projet : développement en cours. Les modules de gestion
des tiers, factures, paiements et écritures comptables sont déjà
développés.
Le journal comptable (consultation), le grand livre, la
balance, le tableau de bord, les exports PDF et l'audit restent à
réaliser ou à finaliser.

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
- Mise à jour du statut d'une facture lorsqu'elle est entièrement réglée.

Écritures comptables :
- Consultation des écritures et de leurs lignes.
- Affichage des montants au débit et au crédit.
- Contrôle du nombre minimal de lignes et de l'équilibre débit/crédit.
- Validation des écritures brouillon.
- Contrôles sur le journal, l'exercice, la période et les comptes utilisés.
- Déclencheurs SQL empêchant l'ajout, la modification ou la suppression de lignes d'une écriture validée, ainsi que la modification ou la suppression d'une écriture validée.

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

Il s'agit d'une application pédagogique de portfolio. Elle n'est pas
présentée comme un logiciel comptable certifié et ne doit pas être
utilisée pour tenir la comptabilité réelle d'une entreprise sans audit,
validation métier, contrôles réglementaires et sécurisation
supplémentaires.

Feuille de route :
- [ ] Développer la consultation du journal comptable.
- [ ] Développer le grand livre par compte et par période.
- [ ] Développer la balance comptable.
- [ ] Créer le tableau de bord financier.
- [ ] Ajouter les exports PDF.
- [ ] Développer l'historique et les fonctions d'audit.
- [ ] Renforcer les contrôles de clôture et de période comptable.
- [ ] Effectuer une campagne complète de tests fonctionnels et de
  sécurité.
- [ ] Finaliser l'ergonomie et le responsive design.

Auteur :
Projet personnel de formation et de portfolio -- développement PHP /
MySQL et apprentissage de la comptabilité générale française.