<?php

namespace App\Controllers;

use App\Core\View;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $pref = \App\Core\Gate::user()['pref_periode'] ?? null;   // « Mes préférences »
        $key  = DashboardService::normalize($this->query()['periode'] ?? $pref);
        $data = (new DashboardService())->build($key);

        View::render('dashboard/index', $data + [
            'title'       => 'Tableau de bord',
            'periods'     => DashboardService::PERIODS,
            'breadcrumbs' => [['label' => 'Tableau de bord']],
        ], 'layouts/app');
    }
}
