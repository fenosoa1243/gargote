# Gargote – formulaires de création et modification

Ce correctif ajoute les formulaires et traitements d'enregistrement pour les modules Clients, Catégories, Produits et Commandes.

## Fichiers concernés

- `app/Controllers/ModuleController.php` : validation, création, modification et enregistrement SQLite.
- `resources/views/modules/form.php` : formulaire partagé selon le module.
- `config/modules.php` : association des bonnes pages de liste aux modules Produits, Catégories et Commandes.
- `public/assets/css/app.css` : styles des champs des formulaires.

## Installation

1. Faire une copie de sécurité du dépôt cloné.
2. Extraire le ZIP à la racine du dépôt `gargote` en conservant les dossiers. Accepter le remplacement des fichiers.
3. Vérifier que la base SQLite est initialisée avec `database/schema.sql` et les migrations du projet.
4. Ouvrir l'application et tester dans cet ordre : Catégories, Produits, Clients, puis Commandes.
5. Ouvrir GitHub Desktop : les fichiers remplacés et ajoutés doivent apparaître dans Changes.

## Fonctionnement

- Les formulaires utilisent le jeton CSRF déjà présent dans le projet.
- Les données sont validées côté serveur avant l'écriture dans SQLite.
- Les formulaires de modification sont préremplis avec les données existantes.
- Une commande créée ou modifiée dans ce formulaire contient actuellement une seule ligne de produit. Le prix unitaire est récupéré depuis le catalogue et le total est recalculé côté serveur.
- La création de produits nécessite au préalable au moins une catégorie. La création de commandes nécessite au préalable au moins un produit.

Les fichiers PHP ont été vérifiés avec `php -l`. Le test d'exécution avec SQLite n'a pas pu être effectué dans l'environnement de préparation, car l'extension PHP SQLite n'y est pas installée.
