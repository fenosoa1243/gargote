<?php

namespace App\Middlewares;

use App\Core\Gate;

final class AuthMiddleware
{
    public function before(array $params): void
    {
        if (Gate::user() === null) {
            Gate::deny();   // redirection vers /login avec un message
        }
    }
}