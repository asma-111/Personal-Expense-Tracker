# Personal Expense Tracker

Application web de gestion de finances personnelles : enregistrer ses revenus et ses dépenses, suivre son solde et analyser ses habitudes grâce à des statistiques et des graphiques.

> Solde = Total des revenus − Total des dépenses

## Fonctionnalités

- **Authentification** : inscription, connexion, déconnexion (mots de passe hachés avec `password_hash()`, vérifiés avec `password_verify()`, sessions PHP, protection CSRF).
- **Revenus et dépenses** : ajouter, modifier, supprimer, consulter l'historique (CRUD complet).
- **Catégories** : catégories par défaut créées à l'inscription (Alimentation, Transport, Shopping, Logement, Santé, Loisirs / Salaire, Bourse d'études, Aide familiale…) et gestion personnalisée.
- **Calcul automatique du solde** : recalculé par le serveur à chaque ajout, modification ou suppression.
- **Statistiques** : graphique circulaire (répartition par catégorie) et graphique en barres (revenus vs dépenses sur 6 mois) avec Chart.js.
- **Filtres et recherche** : par texte, type, catégorie, mois ou période.
- **Interface responsive** : ordinateur, tablette et mobile.

## Technologies

| Technologie | Rôle |
|---|---|
| HTML / CSS / JavaScript | Interface utilisateur |
| Chart.js | Graphiques |
| PHP 7.4+ (PDO) | Logique métier et API JSON |
| MySQL / MariaDB | Stockage des données |

## Installation (XAMPP / WAMP / MAMP)

1. Copier le dossier `personal-expense-tracker/` dans `htdocs/` (XAMPP) ou `www/` (WAMP).
2. Démarrer **Apache** et **MySQL**.
3. Ouvrir **phpMyAdmin** → onglet *Importer* → choisir `database/expense_tracker.sql` → *Exécuter*.
4. Vérifier la connexion dans `config/database.php`. Par défaut : hôte `localhost`, base `expense_tracker`, utilisateur `root`, mot de passe vide. Ces valeurs peuvent être remplacées par les variables d'environnement `DB_HOST`, `DB_NAME`, `DB_USER` et `DB_PASSWORD`.
5. Ouvrir <http://localhost/personal-expense-tracker/> et créer un compte.

## Structure du projet

```
personal-expense-tracker/
├── assets/        css/ (style, dashboard, responsive), js/ (main, transactions, charts, validation), images/
├── config/        database.php        → connexion PDO
├── includes/      header, sidebar, footer, auth_check, helpers
├── pages/         dashboard, transactions, add-transaction, categories, statistics
├── api/           transactions.php, categories.php, statistics.php   (réponses JSON)
├── auth/          login, register, logout
├── database/      expense_tracker.sql
└── index.php      point d'entrée (redirige vers login ou dashboard)
```

## API (JSON)

| Endpoint | Méthodes | Description |
|---|---|---|
| `api/transactions.php` | GET, POST, PUT, DELETE | Liste filtrable + totaux, création, modification, suppression |
| `api/categories.php` | GET, POST, PUT, DELETE | Gestion des catégories (suppression refusée si elles sont utilisées) |
| `api/statistics.php` | GET | Totaux, répartition par catégorie, évolution mensuelle |

Toutes les requêtes exigent une session ouverte ; les requêtes qui modifient des données exigent aussi l'en-tête `X-CSRF-Token`.

## Sécurité

- Requêtes préparées PDO (protection contre l'injection SQL).
- Échappement systématique des sorties HTML (protection XSS).
- Chaque requête est filtrée par `user_id` : un utilisateur ne voit que ses données.
- Clés étrangères composites `(category_id, user_id)` : une transaction ne peut pas utiliser la catégorie d'un autre utilisateur.
- Jetons CSRF sur les formulaires et sur les appels API.

## Améliorations possibles

- Gestion des budgets mensuels par catégorie (la table `budgets` existe déjà dans le schéma).
- Export des transactions en CSV / PDF.
- Pagination de l'historique.
- Thème sombre.

## Auteure

Projet réalisé dans le cadre d'un apprentissage Full Stack (PHP / MySQL).
