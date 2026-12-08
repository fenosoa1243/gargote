<?php

namespace App\Controllers;

use App\Core\Gate;
use App\Core\Response;
use App\Core\View;

final class HomeController extends Controller
{
    /** Visiteur : page de présentation. Connecté : son accueil. */
    public function index(): void
    {
        if (Gate::user() !== null) {
            Response::redirect('/accueil');
        }
        View::render('home/landing', ['title' => 'Bienvenue']);
    }

    public function accueil(): void
    {
        View::render('accueil', ['title' => 'Accueil'], 'layouts/app');
    }
}