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

    /** Transitions autorisées : statut actuel => statuts suivants possibles. */
    public const TRANSITIONS = [
        'en_attente'     => ['en_preparation', 'annulee'],
        'en_preparation' => ['prete', 'annulee'],
        'prete'          => ['terminee', 'annulee'],
        'terminee'       => [],
        'annulee'        => [],
    ];

    /** Terminée ou annulée : plus aucune modification (historique figé). */
    public static function isLocked(string $statut): bool
    {
        return (self::TRANSITIONS[$statut] ?? []) === [];
    }

    /** Client et lignes modifiables uniquement tant que la commande est en attente. */
    public static function linesEditable(string $statut): bool
    {
        return $statut === 'en_attente';
    }

    /** Statuts proposables depuis $statut : le statut actuel et ses suivants. @return array<string,string> */
    public static function allowedStatuts(string $statut): array
    {
        $keys = array_merge([$statut], self::TRANSITIONS[$statut] ?? []);
        return array_intersect_key(self::STATUTS, array_flip($keys));
    }
}
