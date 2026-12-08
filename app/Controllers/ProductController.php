<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;

final class ProductController extends Controller
{
    public function index(): void
    {
        $categories = array_column((new CategoryRepository())->options(), 'nom', 'id');

        View::render('products/index', [
            'title'       => 'Produits',
            'list'        => (new ProductRepository())->paginate($this->query()),
            'categories'  => $categories,
            'breadcrumbs' => [['label' => 'Produits']],
        ], 'layouts/app');
    }
}