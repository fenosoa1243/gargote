<?php

namespace App\Core;

/** Identifiants de formulaire à usage unique : empêche le double envoi. */
final class FormGuard
{
    private const MAX = 40;   // formulaires ouverts en parallèle (onglets)

    public static function issue(): string
    {
        Session::start();
        $nonce = bin2hex(random_bytes(16));

        $list = $_SESSION['_forms'] ?? [];
        $list[$nonce] = time();
        if (count($list) > self::MAX) {
            asort($list);
            $list = array_slice($list, -self::MAX, null, true);
        }
        $_SESSION['_forms'] = $list;

        return $nonce;
    }

    /** Vrai une seule fois par identifiant. */
    public static function consume(mixed $nonce): bool
    {
        if (!is_string($nonce) || !isset($_SESSION['_forms'][$nonce])) {
            return false;
        }
        unset($_SESSION['_forms'][$nonce]);
        return true;
    }
}