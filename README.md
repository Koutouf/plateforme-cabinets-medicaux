# Cabinet de cardiologie

Application web de gestion d'un cabinet de cardiologie, développée avec Symfony 7.4. Elle permet de gérer les médecins, les patients, les rendez-vous, les dossiers médicaux et les ordonnances.

## Objectifs du projet

- Faciliter la prise et la gestion des rendez-vous.
- Permettre aux patients de consulter les informations des médecins.
- Centraliser les dossiers médicaux et les allergies des patients.
- Gérer les médicaments et les ordonnances.
- Assurer la confidentialité et la sécurité des données médicales.

## Technologies utilisées

- PHP 8.2+
- Symfony 7.4 LTS
- Doctrine ORM et Doctrine Migrations
- MySQL / MariaDB
- Twig
- Bootstrap
- JavaScript
- Chart.js
- Monolog

## Fonctionnalités principales

### Espace patient

- Inscription et authentification.
- Consultation et recherche des médecins par nom ou spécialité.
- Consultation du profil personnel.
- Prise de rendez-vous selon les disponibilités des médecins.
- Consultation et annulation des propres rendez-vous, sous réserve de la règle des 24 heures.
- Consultation du dossier médical et des allergies.
- Consultation et téléchargement des ordonnances autorisées au format PDF.

### Espace administrateur

- Gestion des médecins et de leurs photos.
- Gestion des médicaments et de leurs contre-indications.
- Gestion des indisponibilités des médecins.
- Gestion des rendez-vous et de leurs statuts.
- Gestion des patients et activation des comptes.
- Gestion des dossiers médicaux.
- Création et gestion des ordonnances et de leurs lignes.
- Génération des ordonnances PDF.
- Consultation des statistiques.

## Architecture fonctionnelle

Le projet comprend les entités suivantes :

- User
- Medecin
- Indisponibilite
- RendezVous
- DossierMedical
- Medicament
- Ordonnance
- LigneOrdonnance

Les énumérations utilisées sont :

- `StatutRendezVous` : `EN_ATTENTE`, `CONFIRME`, `ANNULE`, `TERMINE`.
- `Allergie` : `PENICILLINE`, `ASPIRINE`, `AINS`, `SULFAMIDES`, `IODE`, `LATEX`, `ARACHIDE`, `LACTOSE`.

## Règles de gestion importantes

- Un médecin ne peut pas avoir deux rendez-vous qui se chevauchent.
- Un rendez-vous doit être fixé dans le futur et pendant les horaires d'ouverture.
- Les indisponibilités du médecin doivent être respectées.
- La disponibilité est vérifiée côté serveur lors de l'enregistrement.
- Un nouveau rendez-vous possède initialement le statut `EN_ATTENTE`.
- Un patient ne peut annuler que ses propres rendez-vous, avec un préavis de 24 heures.
- Une ordonnance doit contenir au moins une ligne.
- Une ordonnance doit être associée à un rendez-vous autorisé et confirmé ou terminé.
- Les allergies et contre-indications doivent être vérifiées avant la validation d'une ordonnance.

## Organisation des équipes

Le développement est réparti entre deux binômes.

### Binôme A – Gestion des rendez-vous

Responsabilités :

- User
- Medecin
- Indisponibilite
- RendezVous
- Authentification et gestion des rôles.
- Gestion des médecins et de leurs disponibilités.
- Réservation et annulation des rendez-vous.
- Prévention des doubles réservations.
- Gestion des statuts et statistiques des rendez-vous.

### Binôme B – Gestion médicale

Responsabilités :

- DossierMedical
- Medicament
- Ordonnance
- LigneOrdonnance
- Gestion des dossiers médicaux.
- Gestion des médicaments et contre-indications.
- Gestion des ordonnances et génération PDF.
- Vérification des allergies avec `VerificateurAllergies`.
- Protection des données médicales et journalisation.

**Important :** l'entité `User` appartient au Binôme A. Toute modification par le Binôme B doit être discutée et validée au préalable.

## Installation du projet

### Prérequis

- PHP 8.2 ou supérieur.
- Composer.
- Symfony CLI.
- MySQL ou MariaDB.

### Étapes

1. Cloner le dépôt :

   ```bash
   git clone URL_DU_DEPOT
   cd NOM_DU_PROJET
   ```

2. Installer les dépendances :

   ```bash
   composer install
   ```

3. Configurer la base de données dans `.env.local` :

   ```dotenv
   DATABASE_URL="mysql://USER:PASSWORD@127.0.0.1:3306/cabinet_cardiologie?serverVersion=8.0"
   ```

4. Créer la base de données :

   ```bash
   php bin/console doctrine:database:create
   ```

5. Exécuter les migrations :

   ```bash
   php bin/console doctrine:migrations:migrate
   ```

6. Lancer le serveur :

   ```bash
   symfony server:start
   ```

## Sécurité

La sécurité est une priorité, car l'application traite des données médicales sensibles.

- Gestion des rôles `ROLE_PATIENT` et `ROLE_ADMIN`.
- Utilisation de Symfony Voters pour contrôler les accès.
- Protection CSRF des formulaires.
- Validation des données côté serveur.
- Protection contre les injections SQL grâce à Doctrine.
- Échappement des données dans Twig.
- Vérification du type MIME et de la taille des fichiers téléversés.
- Stockage sécurisé des documents médicaux.
- Chiffrement des données sensibles avec libsodium.
- Journalisation des actions sensibles.
- Protection des téléchargements PDF et des accès aux dossiers médicaux.

## Branches Git

- `main` : version stable du projet.
- `develop` : branche d'intégration.
- `feature/...` : nouvelles fonctionnalités.
- `fix/...` : corrections.
- `docs/...` : documentation.
- `chore/...` : maintenance et configuration.

Les contributions doivent passer par une Pull Request vers `develop`.

## Planning prévisionnel

| Semaine | Travail prévu |
|---|---|
| Semaine 1 | Configuration, dépôt, entités, énumérations, migrations et interfaces de base |
| Semaine 2 | CRUD, authentification, templates, téléversements et PDF |
| Semaine 3 | Réservation, vérification des allergies, chiffrement, journalisation et statistiques |
| Semaine 4 | Sécurité, tests, intégration, responsive design et démonstration |

## État du projet

Projet en cours de développement. Les fonctionnalités seront intégrées progressivement par les deux binômes.
