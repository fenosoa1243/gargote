<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CategoryRepository;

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
}