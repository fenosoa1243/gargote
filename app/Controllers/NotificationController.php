<?php

namespace App\Controllers;

use App\Core\Gate;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\NotificationRepository;

/** Chacun ne voit et ne traite que ses propres notifications. */
final class NotificationController extends Controller
{
    public function index(): void
    {
        View::render('notifications/index', [
            'title'         => t('Notifications'),
            'notifications' => (new NotificationRepository())->listFor((int) Gate::user()['id']),
            'breadcrumbs'   => [['label' => t('Notifications')]],
        ], 'layouts/app');
    }

    /** Marque comme lue, puis ouvre l'élément concerné. */
    public function read(string $id): void
    {
        $this->verifyCsrf('/notifications');
        $repo = new NotificationRepository();
        $uid  = (int) Gate::user()['id'];

        $n = $repo->find((int) $id, $uid);
        if ($n === null) {
            Response::notFound(t('Notification introuvable'), t("Cette notification n'existe pas."), t('Notifications'), '/notifications');
        }
        $repo->markRead((int) $id, $uid);
        Response::redirect(safe_path($n['url'], '/notifications'));
    }

    public function readAll(): void
    {
        $this->verifyCsrf('/notifications');
        (new NotificationRepository())->markAllRead((int) Gate::user()['id']);
        Session::flash('success', t('Toutes les notifications ont été marquées comme lues.'));
        Response::redirect('/notifications');
    }
}
