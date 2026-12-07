<?php

namespace App\Controllers;

use App\Core\View;

final class PageController extends Controller
{
    public function orders(): void      { $this->page('Commandes', 'La liste des commandes sera développée à l\'étape 4.'); }
    public function orderCreate(): void { $this->page('Nouvelle commande', 'Le formulaire de commande sera développé à l\'étape 6.'); }
    public function customers(): void   { $this->page('Clients', 'La gestion des clients sera développée aux étapes 4 à 6.'); }
    public function products(): void    { $this->page('Plats', 'La gestion des plats sera développée aux étapes 4 à 6.'); }
    public function categories(): void  { $this->page('Catégories', 'La gestion des catégories sera développée aux étapes 4 à 6.'); }
    public function dashboard(): void   { $this->page('Tableau de bord', 'Les statistiques seront développées à l\'étape 8.'); }

    private function page(string $heading, string $description): void
    {
        View::render('modules/placeholder', [
            'title'       => $heading,
            'heading'     => $heading,
            'description' => $description,
        ], 'layouts/app');
    }
}