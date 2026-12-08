<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CustomerRepository;
use App\Core\Response;
use App\Core\Session;
use App\Services\FormValidator;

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

        private const FIELDS = ['nom', 'prenom', 'telephone', 'adresse'];

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        $in   = $this->begin('/clients/creer', '/clients', self::FIELDS);
        $repo = new CustomerRepository();
        $r    = FormValidator::customer($in);

        $errors = $r['errors'] + $this->duplicatePhone($repo, $r, null);
        if ($errors) {
            $this->invalid('/clients/creer', $errors, $in);
        }

        $id = $repo->create($r['data']);
        Session::flash('success', sprintf('Le client « %s » a été créé.', full_name($r['data']['prenom'], $r['data']['nom'])));
        Response::redirect("/clients/$id");
    }

    public function edit(string $id): void
    {
        $this->form($this->findOrFail((int) $id));
    }

    public function update(string $id): void
    {
        $id       = (int) $id;
        $customer = $this->findOrFail($id);
        $repo     = new CustomerRepository();

        $in = $this->begin("/clients/$id/modifier", "/clients/$id", self::FIELDS);
        $r  = FormValidator::customer($in);

        $errors = $r['errors'] + $this->duplicatePhone($repo, $r, $id);
        if ($errors) {
            $this->invalid("/clients/$id/modifier", $errors, $in);
        }

        $repo->update($id, $r['data']);
        Session::flash('success', sprintf('Le client « %s » a été modifié.', full_name($r['data']['prenom'], $r['data']['nom'])));
        Response::redirect("/clients/$id");
    }

    public function destroy(string $id): void
    {
        $id = (int) $id;
        $this->findOrFail($id);
        $this->destroyResource('clients', $id, "/clients/$id", '/clients');
    }

    private function findOrFail(int $id): array
    {
        $c = (new CustomerRepository())->find($id);
        if ($c === null) {
            Response::notFound('Client introuvable', "Le client n° $id n'existe pas ou a été supprimé.", 'Clients', '/clients');
        }
        return $c;
    }

    private function duplicatePhone(CustomerRepository $repo, array $r, ?int $exceptId): array
    {
        $tel = $r['data']['telephone'];
        if ($tel === null || isset($r['errors']['telephone'])) {
            return [];
        }
        $dup = $repo->findByPhone($tel, $exceptId);
        return $dup
            ? ['telephone' => sprintf('Ce numéro est déjà utilisé par %s (client n° %d).', full_name($dup['prenom'], $dup['nom']), $dup['id'])]
            : [];
    }

    private function form(?array $customer): void
    {
        $crumbs = [['label' => 'Clients', 'url' => '/clients']];
        if ($customer) {
            $crumbs[] = ['label' => full_name($customer['prenom'], $customer['nom']), 'url' => '/clients/' . (int) $customer['id']];
            $crumbs[] = ['label' => 'Modifier'];
        } else {
            $crumbs[] = ['label' => 'Nouveau client'];
        }

        View::render('customers/form', [
            'title'       => $customer ? 'Modifier le client' : 'Nouveau client',
            'customer'    => $customer,
            'action'      => $customer ? '/clients/' . (int) $customer['id'] . '/modifier' : '/clients',
            'cancelUrl'   => $customer ? '/clients/' . (int) $customer['id'] : '/clients',
            'breadcrumbs' => $crumbs,
        ], 'layouts/app');
    }
}