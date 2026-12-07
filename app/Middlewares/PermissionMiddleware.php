<?php

namespace App\Middlewares;

use App\Core\Gate;

/** Exige une permission de la matrice (un visiteur est renvoyé vers /login). */
final class PermissionMiddleware
{
    public function __construct(private string $permission)
    {
    }

    public function before(array $params): void
    {
        if (!Gate::can($this->permission)) {
            Gate::deny();
        }
    }
}