<?php

namespace App\Middlewares;

use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

final class AuthMiddleware
{
    public function before(array $params): void
    {
        if ((new AuthService())->currentUser() === null) {
            Session::start();
            Session::flash('error', 'Veuillez vous connecter pour accéder à cette page.');
            Response::redirect('/login');
        }
    }
}