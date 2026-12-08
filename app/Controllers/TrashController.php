<?php

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\TrashRepository;
use App\Services\TrashService;

final class TrashController extends Controller
{
    public function index(): void
    {
        $repo = new TrashRepository();
        $type = $this->query()['type'] ?? 'commandes';
        if (!TrashRepository::isType($type)) {
            $type = 'commandes';
        }

        View::render('trash/index', [
            'title'       => 'Corbeille',
            'types'       => TrashRepository::TYPES,
            'type'        => $type,
            'counts'      => $repo->counts(),
            'rows'        => $repo->deleted($type),
            'breadcrumbs' => [['label' => 'Corbeille']],
        ], 'layouts/app');
    }

    public function restore(string $type, string $id): void
    {
        if (!TrashRepository::isType($type)) {
            Response::notFound('Élément introuvable', 'Ce type d\'élément n\'existe pas.', 'Corbeille', '/corbeille');
        }
        $back = '/corbeille?type=' . $type;
        $this->verifyCsrf($back);

        $r = (new TrashService())->restore($type, (int) $id);
        Session::flash($r['ok'] ? 'success' : 'error', $r['message']);
        Response::redirect($back);
    }
}
