<?php

return [
    ['label' => 'Accueil',         'icon' => '🏠', 'url' => '/accueil',     'permission' => null], // tout compte connecté
    ['label' => 'Commandes',       'icon' => '🧾', 'url' => '/orders',      'permission' => 'orders.view'],
    ['label' => 'Clients',         'icon' => '👥', 'url' => '/customers',   'permission' => 'customers.manage'],
    ['label' => 'Plats',           'icon' => '🍛', 'url' => '/products',    'permission' => 'products.manage'],
    ['label' => 'Catégories',      'icon' => '🗂️', 'url' => '/categories',  'permission' => 'categories.manage'],
    ['label' => 'Tableau de bord', 'icon' => '📊', 'url' => '/dashboard',   'permission' => 'dashboard.view'],
    ['label' => 'Utilisateurs',    'icon' => '🔐', 'url' => '/admin/users', 'permission' => 'users.manage'],
];