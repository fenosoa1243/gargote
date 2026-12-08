<?php

namespace App\Core;

use App\Services\AuthService;

final class Gate
{
    public const VISITOR = 'visiteur';

    public const LABELS = [
        'visiteur'     => 'Visiteur',
        'utilisateur'  => 'Utilisateur',
        'gestionnaire' => 'Gestionnaire',
        'admin'        => 'Administrateur',
    ];

    /** Utilisateur connecté (relu en base, mis en cache pour la requête). */
    public static function user(): ?array
    {
        return (new AuthService())->currentUser();
    }

    /** Rôle effectif : celui de la base, ou "visiteur" si non connecté. */
    public static function role(): string
    {
        return self::user()['role'] ?? self::VISITOR;
    }

    /** @param string|string[] $roles */
    public static function hasRole(string|array $roles): bool
    {
        return in_array(self::role(), (array) $roles, true);
    }

    public static function can(string $permission): bool
    {
        return self::roleCan(self::role(), $permission);
    }

    /** Vérifie une permission pour un rôle donné (utile pour les tests). */
    public static function roleCan(string $role, string $permission): bool
    {
        $matrix = Config::get('permissions', []);

        // Permission inconnue ou rôle inconnu => refus (fail closed)
        return isset($matrix[$permission])
            && in_array($role, $matrix[$permission], true);
    }

    /** @return string[] permissions d'un rôle */
    public static function permissionsFor(string $role): array
    {
        $matrix = Config::get('permissions', []);
        return array_keys(array_filter($matrix, fn (array $roles) => in_array($role, $roles, true)));
    }

    /**
     * Refus d'accès : visiteur => page de connexion, connecté => 403.
     * Les refus sont journalisés dans storage/logs/security.log.
     */
    public static function deny(): never
    {
        $user = self::user();

        if ($user === null) {
            // On retient la page demandée pour y revenir après la connexion
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                Session::set('intended', $_SERVER['REQUEST_URI'] ?? '/');
            }
            Session::flash('error', 'Veuillez vous connecter pour accéder à cette page.');
            Response::redirect('/login');
        }

        Logger::write('security.log', sprintf(
            "[%s] 403 user=%d role=%s %s %s ip=%s\n",
            gmdate('c'),
            $user['id'],
            $user['role'],
            $_SERVER['REQUEST_METHOD'] ?? '-',
            parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH),
            $_SERVER['REMOTE_ADDR'] ?? '-'
        ));

        Response::forbidden();
    }
}