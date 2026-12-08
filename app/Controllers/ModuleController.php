<?php

namespace App\Controllers;

use App\Core\Gate;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

/**
 * Contrôleur générique des ressources (clients, produits, catégories, commandes, utilisateurs).
 * Pour l'instant : pages provisoires. Le traitement réel arrive aux étapes 4 à 7.
 */
final class ModuleController extends Controller
{
    private array $m;

    public function __construct(string $key)
    {
        $this->m = config("modules.$key");
    }

    public function index(): void
    {
        $actions = Gate::can($this->perm('create'))
            ? [['label' => '+ ' . $this->m['new'], 'url' => $this->path('/creer'), 'class' => 'btn-primary']]
            : [];

        $this->page($this->m['plural'], "La liste sera développée à l'étape 4.",
            [['label' => $this->m['plural']]], ['actions' => $actions]);
    }

    public function create(): void
    {
        $this->page($this->m['new'], "Le formulaire de création sera développé à l'étape 6.",
            [$this->list(), ['label' => $this->m['new']]],
            ['formAction' => $this->path(), 'backUrl' => $this->path()]);
    }

    public function store(): void
    {
        $this->verifyCsrf($this->path('/creer'));
        Session::flash('info', "Route d'enregistrement opérationnelle : le traitement réel sera ajouté à l'étape 6.");
        Response::redirect($this->path());
    }

    public function show(string $id): void
    {
        $id = (int) $id;
        $actions = [];
        if (Gate::can($this->perm('edit'))) {
            $actions[] = ['label' => 'Modifier', 'url' => $this->path("/$id/modifier"), 'class' => 'btn-outline'];
        }

        $this->page($this->m['detail'] . " n° $id", "La fiche détaillée sera développée à l'étape 5.",
            [$this->list(), ['label' => $this->m['detail'] . " n° $id"]],
            [
                'actions'   => $actions,
                'backUrl'   => $this->path(),
                'deleteUrl' => Gate::can($this->perm('destroy')) ? $this->path("/$id/supprimer") : null,
            ]);
    }

    public function edit(string $id): void
    {
        $id = (int) $id;
        $this->page($this->m['edit'] . " n° $id", "Le formulaire de modification sera développé à l'étape 6.",
            [$this->list(), ['label' => $this->m['detail'] . " n° $id", 'url' => $this->path("/$id")], ['label' => 'Modifier']],
            ['formAction' => $this->path("/$id/modifier"), 'backUrl' => $this->path("/$id")]);
    }

    public function update(string $id): void
    {
        $id = (int) $id;
        $this->verifyCsrf($this->path("/$id/modifier"));
        Session::flash('info', "Route de mise à jour opérationnelle : le traitement réel sera ajouté à l'étape 6.");
        Response::redirect($this->path("/$id"));
    }

    public function destroy(string $id): void
    {
        $this->verifyCsrf($this->path());
        Session::flash('info', "Route de suppression opérationnelle : les comptes utilisateurs ne se suppriment pas : un compte se désactive pour conserver son historique.");
        Response::redirect($this->path());
    }

    // --- Outils internes ---------------------------------------------------

    private function path(string $suffix = ''): string
    {
        return $this->m['path'] . $suffix;
    }

    private function perm(string $action): string
    {
        return $this->m['permissions'][$action];
    }

    private function list(): array
    {
        return ['label' => $this->m['plural'], 'url' => $this->m['path']];
    }

    private function page(string $heading, string $description, array $crumbs, array $extra = []): void
    {
        View::render('modules/placeholder', array_merge([
            'title'       => $heading,
            'heading'     => $heading,
            'description' => $description,
            'breadcrumbs' => $crumbs,
        ], $extra), 'layouts/app');
    }
}