# Gargote

Application web de gestion d'une gargote : clients, catégories, plats et boissons, commandes.

**Technologies** : PHP 8+, FlightPHP 3, SQLite (PDO), architecture MVC, Composer.

## 1. Prérequis

| Outil | Version | Vérification |
|---|---|---|
| PHP | 8.0 ou plus | `php -v` |
| Composer | 2.x | `composer --version` |
| Extensions PHP | `pdo_sqlite`, `sqlite3`, `mbstring`, `curl` (tests) | `php -m` |

### Windows (XAMPP)

1. Ajoutez `C:\xampp\php` à la variable d'environnement `PATH`, puis rouvrez le terminal.
2. Dans `C:\xampp\php\php.ini`, vérifiez que ces lignes ne commencent pas par `;` :
   ```ini
   extension=pdo_sqlite
   extension=sqlite3
   extension=mbstring
   extension=curl
   extension=zip
   extension=openssl
   ```
3. Vérification :
   ```powershell
   php -m | findstr /i "sqlite mbstring curl"
   ```

## 2. Installation

Depuis la racine du projet :

```powershell
# 1. Dépendances
composer install

# 2. Configuration
copy .env.example .env

# 3. Base de données (crée database/gargote.sqlite)
composer migrate

# 4. Comptes de démonstration
composer seed

# 5. Données de démonstration : catégories, plats, clients, commandes (optionnel)
composer seed:demo
```

## 3. Lancer l'application

```powershell
composer start
```

Ouvrez **http://localhost:8000**.

> Le serveur doit être lancé avec le dossier `public/` comme racine (déjà inclus dans `composer start`, soit `php -S localhost:8000 -t public`). Lancer `php -S` à la racine du projet ne fonctionne pas.

## 4. Comptes de démonstration

Mot de passe commun : `Gargote2026!`

| Rôle | Email | Accès |
|---|---|---|
| Administrateur | `admin@gargote.local` | Tout, y compris utilisateurs et rôles |
| Gestionnaire | `gestionnaire@gargote.local` | Clients, produits, catégories, commandes, tableau de bord |
| Utilisateur | `user@gargote.local` | Commandes et clients |

Ces comptes ne sont créés que si `APP_ENV=local`. Ne les utilisez jamais en production.

## 5. Configuration (`.env`)

| Variable | Valeur par défaut | Rôle |
|---|---|---|
| `APP_NAME` | `Gargote` | Nom affiché |
| `APP_ENV` | `local` | `local` ou `production` |
| `APP_DEBUG` | `true` | Affiche les détails des erreurs (mettre `false` en production) |
| `APP_URL` | `http://localhost:8000` | Utilisé dans les liens de réinitialisation |
| `APP_TIMEZONE` | `Indian/Antananarivo` | Fuseau d'affichage (les dates sont stockées en UTC) |
| `DB_PATH` | `database/gargote.sqlite` | Emplacement de la base SQLite |
| `SESSION_LIFETIME` | `120` | Expiration de session après inactivité (minutes) |
| `MAX_LOGIN_ATTEMPTS` | `5` | Échecs de connexion avant blocage |
| `LOCKOUT_MINUTES` | `15` | Durée du blocage |
| `RESET_TOKEN_TTL` | `60` | Validité du lien de réinitialisation (minutes) |

Le fichier `.env` n'est pas versionné.

## 6. Commandes utiles

| Commande | Effet |
|---|---|
| `composer start` | Lance le serveur sur le port 8000 |
| `composer migrate` | Crée ou met à jour la base (sans perte de données) |
| `composer seed` | Crée les 3 comptes de démonstration |
| `composer seed:demo` | Crée catégories, produits, clients et commandes de démonstration |
| `composer dump-autoload` | Régénère l'autoloading après ajout de classes |

Pour repartir avec des données de démonstration neuves (les comptes sont conservés) :

```powershell
php database/seed_demo.php --reset
```

Pour tout réinitialiser, supprimez `database/gargote.sqlite`, puis relancez `composer migrate`, `composer seed` et `composer seed:demo`.

## 7. Tests

| Commande | Contenu | Serveur requis |
|---|---|---|
| `composer test` | Matrice des permissions | Non |
| `composer test:lists` | Recherche, tri, filtres, pagination | Non |
| `composer test:details` | Fiches, totaux, migration | Non |
| `composer test:navigation` | Routes, menus, redirections par rôle | Oui |
| `composer test:details-http` | Fiches réelles, droits, erreurs 404 | Oui |
| `composer test:forms` | Validation, service de commande, transactions | Non |
| `composer test:forms-http` | Formulaires réels : CSRF, double envoi, droits | Oui |
| `composer test:orders-http` | Cycle de vie d'une commande (statuts, verrouillage, prix historiques) | Oui |

Les tests sans serveur utilisent une base temporaire : vos données ne sont pas touchées.

Pour les tests qui demandent un serveur, ouvrez deux terminaux :

```powershell
# Terminal 1
composer start

# Terminal 2
composer test:navigation
composer test:details-http
```

Ces deux tests attendent les comptes de démonstration avec leurs rôles d'origine et les données de `composer seed:demo`.

## 8. Structure du projet

```
gargote/
├── app/
│   ├── Controllers/    Contrôleurs (une classe par ressource)
│   ├── Core/           Noyau : Gate (droits), Session, Csrf, Database, Listing, View...
│   ├── Middlewares/    Authentification et permissions
│   ├── Models/         Constantes métier (rôles, statuts)
│   ├── Repositories/   Requêtes SQL (PDO, requêtes préparées)
│   ├── Services/       Logique métier (AuthService, Validator, Mailer)
│   └── helpers.php     Fonctions utilisables dans les vues
├── config/             app, database, permissions, navigation, modules, bootstrap
├── database/           schema.sql, migrate.php, migrations/, seeds
├── public/             Point d'entrée (index.php) et assets
├── resources/views/    Vues PHP
├── routes/             Routes organisées par fonctionnalité
├── storage/logs/       Journaux (erreurs, sécurité, emails simulés)
├── tests/              Scripts de test
└── .env                Configuration locale (non versionnée)
```

## 9. Rôles et permissions

La matrice complète est dans `config/permissions.php`.

| Fonctionnalité | Visiteur | Utilisateur | Gestionnaire | Admin |
|---|:-:|:-:|:-:|:-:|
| Connexion / inscription | ✅ | ✅ | ✅ | ✅ |
| Voir et créer des commandes | ❌ | ✅ | ✅ | ✅ |
| Modifier / supprimer des commandes | ❌ | ❌ | ✅ | ✅ |
| Gérer les clients | ❌ | ✅ | ✅ | ✅ |
| Gérer plats et catégories | ❌ | ❌ | ✅ | ✅ |
| Tableau de bord | ❌ | ❌ | ✅ | ✅ |
| Gérer utilisateurs et rôles | ❌ | ❌ | ❌ | ✅ |

Le rôle est toujours relu en base à chaque requête, jamais lu dans la requête du client.

### Règles des commandes

- Un client existant est obligatoire (les anciennes commandes « de passage » restent consultables et modifiables).
- Les prix et le total sont toujours recalculés par le serveur ; le prix unitaire est figé dans la ligne de commande.
- Statuts : `en_attente → en_preparation → prete → terminee`, avec annulation possible tant que la commande n'est pas terminée.
- Modification complète (client, lignes) : seulement en `en_attente`. Ensuite, seul le statut évolue.
- `terminee` et `annulee` : commande verrouillée. Une commande annulée n'est pas comptée comme une vente.

## 10. Journaux

| Fichier | Contenu |
|---|---|
| `storage/logs/app.log` | Erreurs de l'application |
| `storage/logs/php-error.log` | Erreurs PHP |
| `storage/logs/security.log` | Accès refusés (403) |
| `storage/logs/mail.log` | Emails simulés (lien de réinitialisation du mot de passe) |

## 11. Dépannage

| Symptôme | Solution |
|---|---|
| `Failed opening required '...vendor/autoload.php'` | Lancez `composer install` |
| `could not find driver` | Activez `extension=pdo_sqlite` dans `php.ini` |
| Page blanche ou erreur 404 sur toutes les pages | Lancez le serveur avec `composer start` (racine `public/`) |
| `composer` ou `php` non reconnu | Ajoutez-les au `PATH` et rouvrez le terminal |
| Connexion bloquée (« Trop de tentatives ») | Attendez 15 minutes, ou supprimez la base puis `composer migrate` et `composer seed` |
| Le test de navigation échoue sur des rôles | Remettez les rôles d'origine depuis `/admin/utilisateurs`, ou recréez la base |
| Port 8000 occupé | `php -S localhost:8080 -t public`, puis adaptez `APP_URL` dans `.env` |
| Réinitialisation du mot de passe : pas d'email | Normal en local : le lien s'affiche sur la page et dans `storage/logs/mail.log` |

## 12. Avancement

| Étape | Besoin | État |
|---|---|---|
| 1 | Authentification | ✅ |
| 2 | Autorisation et rôles | ✅ |
| 3 | Navigation | ✅ |
| 4 | Listes | ✅ |
| 5 | Détails | ✅ |
| 6 | Formulaires (création, modification) | ✅ |
| 7 | Suppression (logique, corbeille) | À venir |
| 8 | Tableau de bord | À venir |
| 9 | Profil et paramètres | À venir |
| 10 | Retour utilisateur | À venir |