<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Core\Response;
use App\Core\Session;
use App\Services\FormValidator;
use App\Services\NotificationService;
use PDOException;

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

        private const FIELDS = ['nom', 'description', 'category_id', 'type', 'prix', 'disponible', 'stock', 'seuil_alerte'];
    private const DUP    = 'Un produit portant ce nom existe déjà dans cette catégorie.';

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        $in = $this->begin('/produits/creer', '/produits', self::FIELDS);
        $in['disponible'] = $in['disponible'] === '1' ? '1' : '0';

        $r      = FormValidator::product($in);
        $errors = $r['errors'] + $this->relationErrors($r, null);
        if ($errors) {
            $this->invalid('/produits/creer', $errors, $in);
        }

        try {
            $id = (new ProductRepository())->create($r['data']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->invalid('/produits/creer', ['nom' => self::DUP], $in);
            }
            throw $e;
        }

        (new NotificationService())->checkLowStock([$id]);
        Session::flash('success', sprintf('« %s » a été ajouté au catalogue.', $r['data']['nom']));
        Response::redirect("/produits/$id");
    }

    public function edit(string $id): void
    {
        $this->form($this->findOrFail((int) $id));
    }

    public function update(string $id): void
    {
        $id = (int) $id;
        $this->findOrFail($id);

        $in = $this->begin("/produits/$id/modifier", "/produits/$id", self::FIELDS);
        $in['disponible'] = $in['disponible'] === '1' ? '1' : '0';

        $r      = FormValidator::product($in);
        $errors = $r['errors'] + $this->relationErrors($r, $id);
        if ($errors) {
            $this->invalid("/produits/$id/modifier", $errors, $in);
        }

        try {
            (new ProductRepository())->update($id, $r['data']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->invalid("/produits/$id/modifier", ['nom' => self::DUP], $in);
            }
            throw $e;
        }

        (new NotificationService())->checkLowStock([$id]);
        Session::flash('success', sprintf('« %s » a été modifié.', $r['data']['nom']));
        Response::redirect("/produits/$id");
    }

    /** La catégorie doit exister, et le nom doit être libre dans cette catégorie. */
    private function relationErrors(array $r, ?int $exceptId): array
    {
        $e = [];
        if (!isset($r['errors']['category_id']) && !(new CategoryRepository())->exists($r['data']['category_id'])) {
            $e['category_id'] = "La catégorie sélectionnée n'existe pas ou a été supprimée.";
        }
        if (!isset($r['errors']['nom']) && !isset($r['errors']['category_id']) && !isset($e['category_id'])
            && (new ProductRepository())->existsByName($r['data']['nom'], $r['data']['category_id'], $exceptId)) {
            $e['nom'] = self::DUP;
        }
        return $e;
    }

    public function destroy(string $id): void
    {
        $id = (int) $id;
        $this->findOrFail($id);
        $this->destroyResource('produits', $id, "/produits/$id", '/produits');
    }

    private function findOrFail(int $id): array
    {
        $p = (new ProductRepository())->find($id);
        if ($p === null) {
            Response::notFound('Produit introuvable', "Le produit n° $id n'existe pas ou a été supprimé.", 'Produits', '/produits');
        }
        return $p;
    }

    private function form(?array $product): void
    {
        $crumbs = [['label' => 'Produits', 'url' => '/produits']];
        if ($product) {
            $crumbs[] = ['label' => $product['nom'], 'url' => '/produits/' . (int) $product['id']];
            $crumbs[] = ['label' => 'Modifier'];
        } else {
            $crumbs[] = ['label' => 'Nouveau produit'];
        }

        View::render('products/form', [
            'title'       => $product ? 'Modifier le produit' : 'Nouveau produit',
            'product'     => $product,
            'categories'  => array_column((new CategoryRepository())->options(), 'nom', 'id'),
            'action'      => $product ? '/produits/' . (int) $product['id'] . '/modifier' : '/produits',
            'cancelUrl'   => $product ? '/produits/' . (int) $product['id'] : '/produits',
            'breadcrumbs' => $crumbs,
        ], 'layouts/app');
    }
}