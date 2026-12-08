<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CustomerRepository;
use App\Core\Response;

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

    public function show(string $id): void
    {
        $id   = (int) $id;
        $repo = new CustomerRepository();

        $customer = $repo->find($id);
        if ($customer === null) {
            Response::notFound('Client introuvable', "Le client n° $id n'existe pas ou a été supprimé.", 'Clients', '/clients');
        }

        $name = full_name($customer['prenom'], $customer['nom']);
        View::render('customers/show', [
            'title'       => $name,
            'customer'    => $customer,
            'stats'       => $repo->stats($id),
            'orders'      => $repo->recentOrders($id, 10),
            'breadcrumbs' => [['label' => 'Clients', 'url' => '/clients'], ['label' => $name]],
        ], 'layouts/app');
    }
}