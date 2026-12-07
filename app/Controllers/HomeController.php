<?php

namespace App\Controllers;

use App\Core\Response;
use App\Core\View;
use App\Services\AuthService;

final class HomeController extends Controller
{
    public function index(): void
    {
        $auth = new AuthService();
        Response::redirect($auth->currentUser() ? '/dashboard' : '/login');
    }

    public function dashboard(): void
    {
        $user = (new AuthService())->currentUser();
        View::render('dashboard', ['title' => 'Tableau de bord', 'user' => $user], 'layouts/app');
    }
}