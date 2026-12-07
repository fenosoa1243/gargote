<?php

namespace App\Middlewares;

use App\Core\Response;
use App\Services\AuthService;

final class GuestMiddleware
{
    public function before(array $params): void
    {
        if ((new AuthService())->currentUser() !== null) {
            Response::redirect('/dashboard');
        }
    }
}