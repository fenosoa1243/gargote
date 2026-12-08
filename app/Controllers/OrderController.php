<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\OrderRepository;

final class OrderController extends Controller
{
    public function index(): void
    {
        View::render('orders/index', [
            'title'       => 'Commandes',
            'list'        => (new OrderRepository())->paginate($this->query()),
            'breadcrumbs' => [['label' => 'Commandes']],
        ], 'layouts/app');
    }
}