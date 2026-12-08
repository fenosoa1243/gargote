<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Core\Response;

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

     public function show(string $id): void
    {
        $id   = (int) $id;
        $repo = new ProductRepository();

        $product = $repo->find($id);
        if ($product === null) {
            Response::notFound('Produit introuvable', "Le produit n° $id n'existe pas ou a été supprimé.", 'Produits', '/produits');
        }

        View::render('products/show', [
            'title'       => $product['nom'],
            'product'     => $product,
            'stats'       => $repo->stats($id),
            'breadcrumbs' => [['label' => 'Produits', 'url' => '/produits'], ['label' => $product['nom']]],
        ], 'layouts/app');
    }
}