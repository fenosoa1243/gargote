<?php

namespace App\Controllers;

use App\Core\Gate;
use App\Core\Response;
use App\Core\View;

final class HomeController extends Controller
{
    public function index(): void
    {
        Response::redirect(Gate::user() ? '/accueil' : '/login');
    }

    public function accueil(): void
    {
        View::render('accueil', ['title' => 'Accueil'], 'layouts/app');
    }
}