<?php

/**
 * Matrice des permissions : clé => rôles autorisés.
 * Le visiteur est une personne non connectée (pas un rôle stocké en base).
 * Toute permission absente de cette liste est REFUSÉE à tout le monde.
 */
const V = 'visiteur';
const U = 'utilisateur';
const G = 'gestionnaire';
const A = 'admin';

return [
    'auth.login'        => [V, U, G, A],

    'orders.view'       => [U, G, A],
    'orders.create'     => [U, G, A],
    'orders.update'     => [G, A],
    'orders.delete'     => [G, A],

    'customers.manage'  => [U, G, A],
    'customers.delete'  => [G, A],

    'products.manage'   => [G, A],
    'categories.manage' => [G, A],

    'dashboard.view'    => [G, A],
    'trash.manage'      => [G, A],
    'notifications.view' => [U, G, A],

    'users.manage'      => [A],
    'roles.manage'      => [A],
];