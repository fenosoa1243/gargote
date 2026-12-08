<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\OrderRepository;
use App\Core\Response;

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

    public function show(string $id): void
    {
        $id   = (int) $id;
        $repo = new OrderRepository();

        $order = $repo->find($id);
        if ($order === null) {
            Response::notFound('Commande introuvable', "La commande n° $id n'existe pas ou a été supprimée.", 'Commandes', '/commandes');
        }

        $lines = $repo->lines($id);

        View::render('orders/show', [
            'title'       => "Commande n° $id",
            'order'       => $order,
            'lines'       => $lines,
            // Source de vérité : la somme des lignes
            'computed'    => (int) array_sum(array_map('intval', array_column($lines, 'sous_total'))),
            'items'       => (int) array_sum(array_map('intval', array_column($lines, 'quantite'))),
            'breadcrumbs' => [['label' => 'Commandes', 'url' => '/commandes'], ['label' => "Détail de la commande n° $id"]],
        ], 'layouts/app');
    }
}