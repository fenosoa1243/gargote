<?php

$legacy = [
    '/orders'        => '/commandes',
    '/orders/create' => '/commandes/creer',
    '/customers'     => '/clients',
    '/products'      => '/produits',
    '/admin/users'   => '/admin/utilisateurs',
];

foreach ($legacy as $from => $to) {
    Flight::route("GET $from", function () use ($to) {
        header("Location: $to", true, 301);
        exit;
    });
}