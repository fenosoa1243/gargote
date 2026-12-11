<?php

namespace App\Services;

use RuntimeException;

/** Stock insuffisant au moment de l'enregistrement (cas de deux commandes simultanées). */
final class StockException extends RuntimeException
{
    public function __construct(public readonly string $produit, public readonly int $disponible)
    {
        parent::__construct(sprintf('Stock insuffisant pour « %s » : %d disponible(s).', $produit, $disponible));
    }
}
