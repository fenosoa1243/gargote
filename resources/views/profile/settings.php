<div class="card form-card">
    <h1>Mes préférences</h1>
    <p class="muted">Ces réglages ne concernent que votre compte.</p>

    <form method="post" action="/parametres" class="form" data-validate data-once novalidate>
        <?= form_fields() ?>
        <?= select_field('pref_per_page', 'Éléments par page dans les listes', ['' => 'Par défaut (' . \App\Core\Listing::DEFAULT_PER_PAGE . ')'] + array_combine(
            \App\Services\ProfileService::PER_PAGE, array_map(fn ($n) => $n . ' par page', \App\Services\ProfileService::PER_PAGE)
        ), old('pref_per_page', (string) ($user['pref_per_page'] ?? ''))) ?>

        <?php if (can('dashboard.view')): ?>
            <?= select_field('pref_periode', 'Période du tableau de bord à l\'ouverture', ['' => 'Par défaut (30 derniers jours)'] + $periods,
                old('pref_periode', (string) ($user['pref_periode'] ?? ''))) ?>
        <?php endif; ?>

        <?php partial('form_actions', ['cancel' => '/profil']); ?>
    </form>
</div>
