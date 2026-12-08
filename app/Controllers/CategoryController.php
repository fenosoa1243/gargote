<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Core\Response;

final class CategoryController extends Controller
{
    public function index(): void
    {
        View::render('categories/index', [
            'title'       => 'Catégories',
            'list'        => (new CategoryRepository())->paginate($this->query()),
            'breadcrumbs' => [['label' => 'Catégories']],
        ], 'layouts/app');
    }

     public function show(string $id): void
    {
        $id   = (int) $id;
        $repo = new CategoryRepository();

        $category = $repo->find($id);
        if ($category === null) {
            Response::notFound('Catégorie introuvable', "La catégorie n° $id n'existe pas ou a été supprimée.", 'Catégories', '/categories');
        }

        View::render('categories/show', [
            'title'       => $category['nom'],
            'category'    => $category,
            'products'    => $repo->products($id, 50),
            'breadcrumbs' => [['label' => 'Catégories', 'url' => '/categories'], ['label' => $category['nom']]],
        ], 'layouts/app');
    }
}