<?php

return [
    ['label' => 'Accueil',         'icon' => '🏠', 'url' => '/accueil',            'permission' => null,               'group' => 'Général'],
    ['label' => 'Commandes',       'icon' => '🧾', 'url' => '/commandes',          'permission' => 'orders.view',      'group' => 'Activité'],
    ['label' => 'Clients',         'icon' => '👥', 'url' => '/clients',            'permission' => 'customers.manage', 'group' => 'Activité'],
    ['label' => 'Produits',        'icon' => '🍛', 'url' => '/produits',           'permission' => 'products.manage',  'group' => 'Catalogue'],
    ['label' => 'Catégories',      'icon' => '🗂️', 'url' => '/categories',         'permission' => 'categories.manage','group' => 'Catalogue'],
    ['label' => 'Tableau de bord', 'icon' => '📊', 'url' => '/dashboard',          'permission' => 'dashboard.view',   'group' => 'Pilotage'],
    ['label' => 'Corbeille',       'icon' => '🗑️', 'url' => '/corbeille',          'permission' => 'trash.manage',     'group' => 'Administration'],
    ['label' => 'Utilisateurs',    'icon' => '🔐', 'url' => '/admin/utilisateurs', 'permission' => 'users.manage',     'group' => 'Administration'],
];