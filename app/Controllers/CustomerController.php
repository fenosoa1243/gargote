<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CustomerRepository;

final class CustomerController extends Controller
{
    public function index(): void
    {
        View::render('customers/index', [
            'title'       => 'Clients',
            'list'        => (new CustomerRepository())->paginate($this->query()),
            'breadcrumbs' => [['label' => 'Clients']],
        ], 'layouts/app');
    }
}