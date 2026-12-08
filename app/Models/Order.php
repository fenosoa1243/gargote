<?php

namespace App\Models;

final class Order
{
    public const STATUTS = [
        'en_attente'     => 'En attente',
        'en_preparation' => 'En préparation',
        'servie'         => 'Servie',
        'payee'          => 'Payée',
        'annulee'        => 'Annulée',
    ];
}