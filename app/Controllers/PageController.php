<?php

namespace App\Controllers;

use App\Core\View;

final class PageController extends Controller
{
    public function profil(): void
    {
        $this->page('Mon profil', "Les informations personnelles et le changement de mot de passe seront développés à l'étape 9.");
    }

    private function page(string $heading, string $description): void
    {
        View::render('modules/placeholder', [
            'title'       => $heading,
            'heading'     => $heading,
            'description' => $description,
            'breadcrumbs' => [['label' => $heading]],
        ], 'layouts/app');
    }
}