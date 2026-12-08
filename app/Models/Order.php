<?php

namespace App\Models;

final class Order
{
    public const STATUTS = [
        'en_attente'     => 'En attente',
        'en_preparation' => 'En préparation',
        'prete'          => 'Prête',
        'terminee'       => 'Terminée',
        'annulee'        => 'Annulée',
    ];
}