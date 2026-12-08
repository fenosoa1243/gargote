<?php

// Même permission pour toutes les actions d'une ressource
$all = fn (string $perm) => array_fill_keys(
    ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy'], $perm
);

return [
    'clients' => [
        'path' => '/clients', 'plural' => 'Clients',
        'new' => 'Nouveau client', 'detail' => 'Fiche client', 'edit' => 'Modifier le client',
        'permissions' => ['destroy' => 'customers.delete'] + $all('customers.manage'),
        'list_controller' => \App\Controllers\CustomerController::class,
    ],
    'produits' => [
        'path' => '/produits', 'plural' => 'Produits',
        'new' => 'Nouveau plat', 'detail' => 'Fiche produit', 'edit' => 'Modifier le produit',
        'permissions' => $all('products.manage'),
        'list_controller' => \App\Controllers\ProductController::class,
    ],
    'categories' => [
        'path' => '/categories', 'plural' => 'Catégories',
        'new' => 'Nouvelle catégorie', 'detail' => 'Fiche catégorie', 'edit' => 'Modifier la catégorie',
        'permissions' => $all('categories.manage'),
        'list_controller' => \App\Controllers\CategoryController::class,
    ],
    'commandes' => [
        'path' => '/commandes', 'plural' => 'Commandes',
        'new' => 'Nouvelle commande', 'detail' => 'Détail de la commande', 'edit' => 'Modifier la commande',
        'permissions' => [
            'index' => 'orders.view',   'show'   => 'orders.view',
            'create' => 'orders.create', 'store'  => 'orders.create',
            'edit' => 'orders.update',  'update' => 'orders.update',
            'destroy' => 'orders.delete',
        ],
        'list_controller' => \App\Controllers\OrderController::class,
    ],
    'utilisateurs' => [
        'path' => '/admin/utilisateurs', 'plural' => 'Utilisateurs',
        'new' => 'Nouvel utilisateur', 'detail' => 'Fiche utilisateur', 'edit' => "Modifier l'utilisateur",
        'permissions' => $all('users.manage'),
        'custom_index' => true,   // la liste est gérée par AdminUserController
    ],
];