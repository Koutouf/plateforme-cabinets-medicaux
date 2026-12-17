# Plateforme multi-cabinets médicaux

Application web Symfony 7.4 permettant à tout cabinet médical (cardiologie, dermatologie, pédiatrie, dentisterie...) de s'inscrire et de gérer ses médecins, ses rendez-vous, ses dossiers médicaux et ses ordonnances. Les patients trouvent un cabinet dans l'annuaire public et réservent en ligne.

Projet universitaire : matière « Développement des applications sécurisées ».

## Concept

1. Un cabinet s'inscrit (informations, logo, justificatif avec numéro d'ordre).
2. Le super administrateur valide ou refuse le cabinet.
3. Le cabinet choisit un plan d'abonnement et configure ses médecins, ses médicaments et ses indisponibilités.
4. Le cabinet apparaît dans l'annuaire public (page `/c/slug`).
5. Les patients cherchent par spécialité et ville, puis réservent.
6. Le cabinet tient les dossiers médicaux et délivre des ordonnances.

L'application est multi-tenant : une seule base de données, chaque donnée appartient à un cabinet.

## Rôles et espaces

| Rôle | Espace | Description |
|---|---|---|
| Visiteur | public | Annuaire, inscription |
| Patient (`ROLE_PATIENT`) | `/patient` | Compte unique valable pour tous les cabinets |
| Gérant du cabinet (`ROLE_CABINET`) | `/cabinet` | Gestion du cabinet |
| Super administrateur (`ROLE_SUPER_ADMIN`) | `/plateforme` | Gestion de la plateforme |

## Règles clés

- Un cabinet n'est visible et ne reçoit des réservations que si son statut est `VALIDE` et son abonnement `ACTIF`.
- Un cabinet `SUSPENDU` perd l'accès immédiatement.
- Un patient a un dossier médical par cabinet.
- Les quotas du plan d'abonnement (médecins, rendez-vous par mois) sont contrôlés côté serveur.
- Paiement simulé : aucune donnée de carte n'est stockée.
- Un rendez-vous est créé `EN_ATTENTE`, puis confirmé par le cabinet. Annulation par le patient possible seulement avant 24 h.
- Une ordonnance exige un rendez-vous `CONFIRME` ou `TERMINE`, au moins une ligne, et un contrôle des allergies.

## Technologies

PHP 8.2+, Symfony 7.4 LTS, Doctrine ORM et Migrations, MySQL, Twig, Bootstrap, Chart.js, Monolog.

## Modèle de données

12 classes et 4 énumérations (voir le dossier `docs`).

- Plateforme : Specialite, Cabinet, PlanAbonnement, Abonnement
- Réservation : User, Medecin, Indisponibilite, RendezVous
- Médical : DossierMedical, Medicament, Ordonnance, LigneOrdonnance
- Énumérations : StatutRendezVous, Allergie, StatutCabinet, StatutAbonnement

## Équipe (3 binômes)

| Binôme | Membre | Domaine |
|---|---|---|
| A | Zeineb Cheffi | Réservation : User, Medecin, Indisponibilite, RendezVous |
| B | Koutouf Chaabani | Médical : DossierMedical, Medicament, Ordonnance, LigneOrdonnance |
| C | Chayma Bouattour | Plateforme : Specialite, Cabinet, PlanAbonnement, Abonnement |

Chacune modifie seulement ses classes. Toucher à la classe d'une autre exige son accord (par exemple `User` appartient à A).

## Sécurité

- Protection contre XSS, injection SQL et CSRF.
- Contrôle d'accès par rôles et Voters.
- Isolation multi-tenant par filtre Doctrine.
- Chiffrement des champs sensibles du dossier médical (libsodium).
- Journal d'audit (Monolog).
- PDF stockés hors dossier public, téléchargement par lien signé et temporaire.
- Upload contrôlé (type MIME, taille, renommage).
- En-têtes HTTP : CSP, X-Frame-Options, X-Content-Type-Options, HSTS.

## Installation

```bash
git clone https://github.com/Koutouf/plateforme-cabinets-medicaux.git
cd plateforme-cabinets-medicaux
git switch develop
composer install
```

Créer un fichier `.env.local` (jamais commité) :

```dotenv
DATABASE_URL="mysql://root:@127.0.0.1:3306/cabinet_cardiologie?serverVersion=8.0"
```

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
symfony server:start
```

## Workflow Git

Voir `CONTRIBUTING.md`. Branches : `main` (stable, démo), `develop` (intégration), `feature/a-...`, `feature/b-...`, `feature/c-...`, `fix/...`, `docs/...`, `chore/...`. Toute fusion dans `develop` passe par une Pull Request relue.

## Planning

| Semaine | Travail prévu |
|---|---|
| 1 | Configuration, entités, énumérations, migration initiale, fixtures |
| 2 | CRUD, authentification, inscription de cabinet, templates, uploads |
| 3 | Logique métier, créneaux, allergies, chiffrement, audit, quotas, statistiques |
| 4 | Sécurité, tests croisés, responsive, production, démo |

## État du projet

En cours de développement.