# Guide de contribution

Ce document définit les règles de collaboration et de contribution au projet Cabinet de cardiologie.

## 1. Organisation du dépôt

Les branches principales sont :

- `main` : version stable et prête pour la démonstration.
- `develop` : branche principale d'intégration.

Les développeurs ne doivent pas effectuer de modifications directement sur `main` ou `develop`.

## 2. Convention de nommage des branches

Chaque fonctionnalité doit être développée dans une branche dédiée.

Formats recommandés :

- `feature/a-nom-fonctionnalite`
- `feature/b-nom-fonctionnalite`
- `fix/description-correction`
- `docs/description-documentation`
- `chore/description-maintenance`

Exemples :

- `feature/a-gestion-rendez-vous`
- `feature/b-gestion-ordonnances`
- `fix/correction-disponibilite`
- `docs/readme-update`

## 3. Workflow Git

1. Récupérer les dernières modifications :

   ```bash
   git checkout develop
   git pull origin develop
   ```

2. Créer une branche :

   ```bash
   git checkout -b feature/a-nom-fonctionnalite
   ```

3. Développer et tester les modifications.

4. Ajouter et valider les changements :

   ```bash
   git add .
   git commit -m "feat: add appointment management"
   ```

5. Envoyer la branche :

   ```bash
   git push -u origin feature/a-nom-fonctionnalite
   ```

6. Ouvrir une Pull Request vers `develop`.

7. Attendre la revue et l'approbation de l'autre binôme avant le merge.

## 4. Convention des commits

Les messages de commit doivent être courts, clairs et descriptifs.

Formats autorisés :

| Type | Utilisation |
|---|---|
| `feat` | Nouvelle fonctionnalité |
| `fix` | Correction d'un bug |
| `docs` | Documentation |
| `chore` | Configuration ou maintenance |
| `test` | Ajout ou modification des tests |
| `refactor` | Amélioration du code sans changement fonctionnel |

Exemples :

```bash
git commit -m "feat: add doctor management"
git commit -m "fix: prevent appointment conflicts"
git commit -m "docs: update installation guide"
git commit -m "test: add appointment validation tests"
```

## 5. Répartition des responsabilités

### Binôme A – Réservation et utilisateurs

Responsabilités principales :

- Entités `User`, `Medecin`, `Indisponibilite` et `RendezVous`.
- Authentification et gestion des rôles.
- Gestion des médecins.
- Gestion des disponibilités et indisponibilités.
- Réservation et annulation des rendez-vous.
- Prévention des conflits de réservation.
- Statistiques liées aux rendez-vous.
- `RendezVousVoter`.

### Binôme B – Gestion médicale

Responsabilités principales :

- Entités `DossierMedical`, `Medicament`, `Ordonnance` et `LigneOrdonnance`.
- Gestion des dossiers médicaux.
- Gestion des médicaments et contre-indications.
- Création et gestion des ordonnances.
- Génération des ordonnances PDF.
- Service `VerificateurAllergies`.
- Chiffrement et journalisation des données médicales.
- Statistiques médicales.
- `DossierMedicalVoter` et `OrdonnanceVoter`.

### Travail commun

Les deux binômes collaborent sur :

- La configuration initiale de Symfony.
- Le diagramme de classes.
- Les migrations et fixtures initiales.
- Les layouts et interfaces communes.
- L'intégration des fonctionnalités.
- Les tests de sécurité.
- La préparation de la démonstration.

**Attention :** l'entité `User` est sous la responsabilité du Binôme A. Le Binôme B doit coordonner toute modification de cette entité avec le Binôme A.

## 6. Gestion des migrations Doctrine

Pour éviter les conflits :

- Toujours récupérer les modifications de `develop` avant de générer une migration.
- Coordonner la génération des migrations lorsque plusieurs développeurs travaillent sur les entités.
- Un seul développeur doit générer la migration pour un même ensemble de modifications.
- En cas de conflit, se coordonner avant de supprimer ou régénérer une migration.

Commandes utiles :

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
php bin/console doctrine:schema:validate
```

## 7. Règles de qualité et de sécurité

Chaque contribution doit respecter les règles suivantes :

- Utiliser les validations Symfony côté serveur.
- Utiliser les énumérations définies pour les valeurs contrôlées.
- Protéger les formulaires avec CSRF.
- Contrôler les accès avec les rôles et les Voters.
- Utiliser Doctrine et les requêtes paramétrées.
- Ne pas afficher de données médicales à des utilisateurs non autorisés.
- Éviter les modifications non coordonnées des entités partagées.
- Tester les fonctionnalités avant d'ouvrir une Pull Request.

## 8. Fichiers interdits dans les commits

Ne jamais envoyer sur GitHub :

- `.env.local`
- `vendor/`
- `var/`
- Les clés privées (`*.pem`, `*.key`).
- Les secrets de production.
- Les bases de données locales.
- Les vrais dossiers médicaux et PDF contenant des données personnelles.
- Les fichiers d'upload locaux et données confidentielles.

Vérifier le `.gitignore` avant chaque commit.

## 9. Pull Requests

Toute modification doit passer par une Pull Request vers `develop`.

Chaque Pull Request doit :

- Avoir un titre explicite.
- Décrire les modifications réalisées.
- Mentionner les tests effectués.
- Signaler les éventuelles migrations.
- Être relue par l'autre partenaire.
- Être approuvée avant le merge.

Ne pas fusionner une Pull Request si elle introduit des erreurs ou des conflits non résolus.

## 10. Communication

Les développeurs doivent communiquer avant toute modification susceptible d'affecter les entités, migrations, interfaces ou fonctionnalités communes.

L'objectif est de garantir une intégration cohérente et d'éviter les conflits entre les deux binômes.
