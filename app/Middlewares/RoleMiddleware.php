<?php

namespace App\Middlewares;

use App\Core\Gate;

/**
 * Exige un ou plusieurs rôles précis. À réserver aux cas qui dépendent du rôle
 * lui-même ; pour tout le reste, préférez PermissionMiddleware.
 * Exemple : (new RoleMiddleware('admin', 'gestionnaire'))
 */
final class RoleMiddleware
{
    private array $roles;

    public function __construct(string ...$roles)
    {
        $this->roles = $roles;
    }

    public function before(array $params): void
    {
        if (!Gate::hasRole($this->roles)) {
            Gate::deny();
        }
    }
}