<?php

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Core\Response;
use App\Core\Session;
use App\Services\FormValidator;
use PDOException;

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

     public function show(string $id): void
    {
        $id   = (int) $id;
        $repo = new CategoryRepository();

        $category = $repo->find($id);
        if ($category === null) {
            Response::notFound('Catégorie introuvable', "La catégorie n° $id n'existe pas ou a été supprimée.", 'Catégories', '/categories');
        }

        View::render('categories/show', [
            'title'       => $category['nom'],
            'category'    => $category,
            'products'    => $repo->products($id, 50),
            'breadcrumbs' => [['label' => 'Catégories', 'url' => '/categories'], ['label' => $category['nom']]],
        ], 'layouts/app');
    }

        private const FIELDS = ['nom', 'description'];
    private const DUP    = 'Une catégorie portant ce nom existe déjà.';

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        $in   = $this->begin('/categories/creer', '/categories', self::FIELDS);
        $repo = new CategoryRepository();
        $r    = FormValidator::category($in);

        $errors = $r['errors'];
        if (!isset($errors['nom']) && $repo->existsByName($r['data']['nom'])) {
            $errors['nom'] = self::DUP;
        }
        if ($errors) {
            $this->invalid('/categories/creer', $errors, $in);
        }

        try {
            $id = $repo->create($r['data']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {   // doublon créé entre-temps
                $this->invalid('/categories/creer', ['nom' => self::DUP], $in);
            }
            throw $e;
        }

        Session::flash('success', sprintf('La catégorie « %s » a été créée.', $r['data']['nom']));
        Response::redirect("/categories/$id");
    }

    public function edit(string $id): void
    {
        $this->form($this->findOrFail((int) $id));
    }

    public function update(string $id): void
    {
        $id = (int) $id;
        $this->findOrFail($id);
        $repo = new CategoryRepository();

        $in = $this->begin("/categories/$id/modifier", "/categories/$id", self::FIELDS);
        $r  = FormValidator::category($in);

        $errors = $r['errors'];
        if (!isset($errors['nom']) && $repo->existsByName($r['data']['nom'], $id)) {
            $errors['nom'] = self::DUP;
        }
        if ($errors) {
            $this->invalid("/categories/$id/modifier", $errors, $in);
        }

        try {
            $repo->update($id, $r['data']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->invalid("/categories/$id/modifier", ['nom' => self::DUP], $in);
            }
            throw $e;
        }

        Session::flash('success', sprintf('La catégorie « %s » a été modifiée.', $r['data']['nom']));
        Response::redirect("/categories/$id");
    }

    public function destroy(string $id): void
    {
        $id = (int) $id;
        $this->findOrFail($id);
        $this->destroyResource('categories', $id, "/categories/$id", '/categories');
    }

    private function findOrFail(int $id): array
    {
        $c = (new CategoryRepository())->find($id);
        if ($c === null) {
            Response::notFound('Catégorie introuvable', "La catégorie n° $id n'existe pas ou a été supprimée.", 'Catégories', '/categories');
        }
        return $c;
    }

    private function form(?array $category): void
    {
        $crumbs = [['label' => 'Catégories', 'url' => '/categories']];
        if ($category) {
            $crumbs[] = ['label' => $category['nom'], 'url' => '/categories/' . (int) $category['id']];
            $crumbs[] = ['label' => 'Modifier'];
        } else {
            $crumbs[] = ['label' => 'Nouvelle catégorie'];
        }

        View::render('categories/form', [
            'title'       => $category ? 'Modifier la catégorie' : 'Nouvelle catégorie',
            'category'    => $category,
            'action'      => $category ? '/categories/' . (int) $category['id'] . '/modifier' : '/categories',
            'cancelUrl'   => $category ? '/categories/' . (int) $category['id'] : '/categories',
            'breadcrumbs' => $crumbs,
        ], 'layouts/app');
    }
}