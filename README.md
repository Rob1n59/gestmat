# GestMat

Application web de gestion de parc et de suivi des prêts de matériel informatique et audiovisuel, développé dans le cadre d'un TP **Symsony** BTS SIO.

---

## Fonctionnalités et gestion des droits

L'accès aux fonctionnalités est cloisonné selon le rôle de l'utilisateur via les attributs `#[IsGranted]` et la hiérarchie des rôles (`ROLE_ADMIN` hérite de `ROLE_GESTIONNAIRE`).

| Fonctionnalité | Visiteur | Élève (`ROLE_USER`) | Gestionnaire (`ROLE_GESTIONNAIRE`) | Admin (`ROLE_ADMIN`) |
| :--- | :---: | :---: | :---: | :---: |
| Consulter le catalogue, rechercher et filtrer | Oui | Oui | Oui | Oui |
| Voir la disponibilité en temps réel | Oui | Oui | Oui | Oui |
| Consulter la fiche détaillée d'un matériel | Oui | Oui | Oui | Oui |
| Consulter ses propres emprunts (**Mes prêts**) | Non | Oui | Oui | Oui |
| Ajouter, modifier ou supprimer du matériel | Non | Non | Oui | Oui |
| Enregistrer un prêt ou un retour | Non | Non | Oui | Oui |
| Accéder au **Suivi des prêts** global et aux retards | Non | Non | Oui | Oui |
| Gérer les catégories de matériel | Non | Non | Non | Oui |

### Règles métier implémentées
* **Disponibilité automatique :** un équipement est considéré comme emprunté tant qu'il possède un prêt dont la `dateRetour` est nulle (`estDisponible()`).
* **Contrôle des emprunts :** impossible de prêter un matériel déjà emprunté ; la date de retour prévue doit obligatoirement être postérieure à la date de début.
* **Protection de l'intégrité :** la suppression d'un matériel actuellement en cours de prêt est bloquée.
* **Sécurité des formulaires :** jetons CSRF sur toutes les actions sensibles (connexion, suppression, enregistrement d'un retour).

---

## Stack technique et architecture

| Couche | Technologie | Rôle |
| :--- | :--- | :--- |
| **Backend** | PHP 8.2+ / Symfony | Architecture MVC, routage, validation, sécurité |
| **ORM & BDD** | Doctrine ORM / MySQL (MariaDB) | Mapping objet-relationnel, migrations, requêtes DQL optimisées |
| **Frontend** | Twig / Bootstrap 5 | Gabarits dynamiques, affichage conditionnel selon les rôles |
| **Jeux de données** | DoctrineFixturesBundle | Génération automatisée des données initiales et comptes de test |

## Modèle de données

L'application repose sur quatre entités Doctrine reliées entre elles :

| Entité | Propriétés principales | Relations |
| :--- | :--- | :--- |
| **`Categorie`** | `id`, `nom` | `OneToMany` vers `Materiel` |
| **`Materiel`** | `id`, `nom`, `reference` (unique), `description`, `dateAchat` | `ManyToOne` vers `Categorie`, `OneToMany` vers `Pret` |
| **`User`** | `id`, `email` (unique), `roles` (JSON), `password` | `OneToMany` vers `Pret` |
| **`Pret`** | `id`, `dateDebut`, `dateRetourPrevue`, `dateRetour` (nullable) | `ManyToOne` vers `Materiel` et `User` (`emprunteur`) |

---

## Installation et lancement

1. **Cloner le dépôt et installer les dépendances :**

   ```bash
   git clone [https://github.com/Rob1n59/GestMat.git](https://github.com/Rob1n59/GestMat.git)
   cd GestMat
   composer install
   ```

2. **Configurer l'accès à la base de données :**

   Créer un fichier `.env.local` à la racine du projet et adapter les identifiants MySQL ou MariaDB :

   ```dotenv
   DATABASE_URL="mysql://root:@127.0.0.1:3306/gestmat?serverVersion=8.0&charset=utf8mb4"
   ```

3. **Créer la base et exécuter les migrations :**

   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```

4. **Charger les données de démonstration (fixtures) :**

   ```bash
   php bin/console doctrine:fixtures:load
   ```

   > **Remarque :** cette commande vide les tables existantes avant d'insérer les données de test.

5. **Lancer le serveur local :**

   ```bash
   symfony server:start
   ```

   *(Alternative sans Symfony CLI : `php -S localhost:8000 -t public`)*

---

## Comptes de test

Le chargement des fixtures génère quatre catégories, dix équipements, trois prêts (un rendu, un en cours, un en retard) ainsi que quatre comptes utilisateurs.

Mot de passe commun à tous les comptes pour faciliter les tests : **`motdepasse`**

| Rôle | Adresse e-mail | Données associées dans les fixtures |
| :--- | :--- | :--- |
| **Administrateur** | `admin@gestmat.fr` | Accès complet (catégories, matériel, prêts) |
| **Gestionnaire** | `gestion@gestmat.fr` | Gestion du matériel et suivi des prêts |
| **Élève** | `eleve@gestmat.fr` | 1 prêt rendu (`MAT-0001`) et 1 prêt en cours (`MAT-0002`) |
| **Élève** | `eleve2@gestmat.fr` | 1 prêt en retard (`MAT-0004`) |

### Structure principale du projet

```text
src/
├── Controller/
│   ├── CategorieController.php   # CRUD des catégories (ROLE_ADMIN)
│   ├── HomeController.php        # Accueil et statistiques adaptées au rôle
│   ├── MaterielController.php    # Catalogue, filtres, fiches et CRUD matériel
│   ├── PretController.php        # Prêts, retours, suivi global et « Mes prêts »
│   └── SecurityController.php    # Authentification (/login et /logout)
├── DataFixtures/
│   └── AppFixtures.php           # 4 catégories, 10 matériels, 4 comptes, 3 prêts
├── Entity/
│   ├── Categorie.php
│   ├── Materiel.php
│   ├── Pret.php
│   └── User.php
├── Form/
│   ├── CategorieType.php
│   ├── MaterielType.php
│   └── PretType.php
└── Repository/                   # Requêtes personnalisées (jointures, recherche)
