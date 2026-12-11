<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\OrderRepository;
use App\Core\Response;
use App\Core\Gate;
use App\Core\Session;
use App\Repositories\CustomerRepository;
use App\Repositories\ProductRepository;
use App\Models\Order;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\StockException;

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

        public function create(): void
    {
        $this->form(null, [], []);
    }

    public function store(): void
    {
        $in     = $this->begin('/commandes/creer', '/commandes', ['customer_id']);
        $result = (new OrderService())->build($in, $_POST['lines'] ?? [], false);

        if ($result['errors']) {
            $this->invalid('/commandes/creer', $result['errors'], $result['old']);
        }

        try {
            $id = (new OrderRepository())->create($result['data'], (int) Gate::user()['id']);
        } catch (StockException $e) {   // stock épuisé entre l'affichage du formulaire et l'enregistrement
            $this->invalid('/commandes/creer', ['lines' => $e->getMessage()], $result['old']);
        }
        (new NotificationService())->checkLowStock(array_column($result['data']['lines'], 'product_id'));

        Session::flash('success', sprintf('Commande n° %d enregistrée : %s.', $id, ariary($result['data']['total'])));
        Response::redirect("/commandes/$id");
    }

    public function edit(string $id): void
    {
        $order = $this->findOrFail((int) $id);
        $this->denyIfLocked($order);
        $this->form($order, (new OrderRepository())->lines((int) $id), []);
    }

    public function update(string $id): void
    {
        $id      = (int) $id;
        $repo    = new OrderRepository();
        $order   = $this->findOrFail($id);
        $current = (string) $order['statut'];
        $this->denyIfLocked($order);

        // Commande déjà lancée : seul le statut peut changer (lignes et prix restent figés)
        if (!Order::linesEditable($current)) {
            $in = $this->begin("/commandes/$id/modifier", "/commandes/$id", ['statut']);
            $r  = (new OrderService())->buildStatusChange($in, $current);
            if ($r['errors']) {
                $this->invalid("/commandes/$id/modifier", $r['errors'], ['statut' => $in['statut']]);
            }
            if (!$repo->updateStatus($id, $current, $r['statut'])) {
                Session::flash('error', 'Cette commande a été modifiée entre-temps : rien n\'a été enregistré.');
                Response::redirect("/commandes/$id");
            }
            (new NotificationService())->orderStatusChanged($id, $r['statut'], (int) Gate::user()['id']);
            if ($r['statut'] === 'annulee') {   // le stock est revenu en rayon
                (new NotificationService())->checkLowStock(array_column($repo->lines($id), 'product_id'));
            }
            Session::flash('success', sprintf('Commande n° %d : statut « %s ».', $id, Order::STATUTS[$r['statut']]));
            Response::redirect("/commandes/$id");
        }

        $oldLines = $repo->lines($id);
        $kept     = $this->keptPrices($oldLines);
        $held     = [];   // quantités déjà réservées dans le stock par cette commande
        foreach ($oldLines as $l) {
            if ((int) $l['stock_applied'] === 1) {
                $held[(int) $l['product_id']] = ($held[(int) $l['product_id']] ?? 0) + (int) $l['quantite'];
            }
        }
        $in     = $this->begin("/commandes/$id/modifier", "/commandes/$id", ['customer_id', 'statut']);
        $result = (new OrderService())->build(
            $in, $_POST['lines'] ?? [], true, $kept,
            $order['customer_id'] !== null ? (int) $order['customer_id'] : null,
            $current, $held
        );

        if ($result['errors']) {
            $this->invalid("/commandes/$id/modifier", $result['errors'], $result['old']);
        }

        try {
            $saved = $repo->update($id, $result['data'], $current);
        } catch (StockException $e) {
            $this->invalid("/commandes/$id/modifier", ['lines' => $e->getMessage()], $result['old']);
        }
        if (!$saved) {
            Session::flash('error', 'Cette commande a été modifiée entre-temps : rien n\'a été enregistré.');
            Response::redirect("/commandes/$id");
        }
        $notify = new NotificationService();
        if ($result['data']['statut'] !== $current) {
            $notify->orderStatusChanged($id, $result['data']['statut'], (int) Gate::user()['id']);
        }
        $notify->checkLowStock(array_merge(array_column($oldLines, 'product_id'), array_column($result['data']['lines'], 'product_id')));
        Session::flash('success', sprintf('Commande n° %d modifiée : %s.', $id, ariary($result['data']['total'])));
        Response::redirect("/commandes/$id");
    }

    /** Une commande terminée ou annulée est un historique : aucune modification. */
    private function denyIfLocked(array $order): void
    {
        if (Order::isLocked((string) $order['statut'])) {
            Session::flash('error', sprintf(
                'La commande n° %d est %s : elle ne peut plus être modifiée.',
                (int) $order['id'], mb_strtolower(Order::STATUTS[$order['statut']])
            ));
            Response::redirect('/commandes/' . (int) $order['id']);
        }
    }

    public function destroy(string $id): void
    {
        $id = (int) $id;
        $this->findOrFail($id);
        $this->destroyResource('commandes', $id, "/commandes/$id", '/commandes');
    }

    private function findOrFail(int $id): array
    {
        $o = (new OrderRepository())->find($id);
        if ($o === null) {
            Response::notFound('Commande introuvable', "La commande n° $id n'existe pas ou a été supprimée.", 'Commandes', '/commandes');
        }
        return $o;
    }

    /** product_id => prix unitaire déjà enregistré dans la commande. */
    private function keptPrices(array $lines): array
    {
        $kept = [];
        foreach ($lines as $l) {
            $kept[(int) $l['product_id']] ??= (int) $l['prix_unitaire'];
        }
        return $kept;
    }

    private function form(?array $order, array $lines, array $unused): void
    {
        $kept = $this->keptPrices($lines);
        $rows = array_map(fn (array $l) => [
            'product_id' => (string) (int) $l['product_id'],
            'quantite'   => (string) (int) $l['quantite'],
        ], $lines);

        $crumbs = [['label' => 'Commandes', 'url' => '/commandes']];
        if ($order) {
            $oid      = (int) $order['id'];
            $crumbs[] = ['label' => "Détail de la commande n° $oid", 'url' => "/commandes/$oid"];
            $crumbs[] = ['label' => 'Modifier'];
        } else {
            $crumbs[] = ['label' => 'Nouvelle commande'];
        }

        View::render('orders/form', [
            'title'       => $order ? 'Modifier la commande n° ' . (int) $order['id'] : 'Nouvelle commande',
            'order'       => $order,
            'lines'       => $rows,
            'keptPrices'  => $kept,
            'keepIds'     => array_keys($kept),
            'customers'   => (new CustomerRepository())->options($order['customer_id'] ?? null ? (int) $order['customer_id'] : null),
            'products'    => (new ProductRepository())->catalogue(),
            'statusOnly'  => $order !== null && !Order::linesEditable((string) $order['statut']),
            'orderLines'  => $order !== null ? (new OrderRepository())->lines((int) $order['id']) : [],
            'action'      => $order ? '/commandes/' . (int) $order['id'] . '/modifier' : '/commandes',
            'cancelUrl'   => $order ? '/commandes/' . (int) $order['id'] : '/commandes',
            'breadcrumbs' => $crumbs,
        ], 'layouts/app');
    }
}