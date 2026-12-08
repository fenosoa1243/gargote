<div class="card list-card" data-list>
    <div class="page-head">
        <h1>Clients</h1>
        <?php if (can('customers.manage')): ?>
            <a class="btn btn-primary btn-sm" href="/clients/creer">+ Nouveau client</a>
        <?php endif; ?>
    </div>

    <form method="get" action="/clients" class="toolbar" data-list-form>
        <div class="field-inline grow">
            <label for="q">Recherche</label>
            <input type="search" id="q" name="q" value="<?= e(get_param('q')) ?>" maxlength="100"
                   placeholder="Nom, prénom, téléphone, adresse ou n°" autocomplete="off" data-live-search>
        </div>
        <?= per_page_select($list) ?>
        <?= list_hidden($list) ?>
        <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
        <?= list_reset_link() ?>
    </form>

    <?php if ($list['total'] === 0): ?>
        <?php partial('empty', [
            'list' => $list, 'emptyTitle' => 'Aucun client',
            'emptyText' => "Aucun client n'est encore enregistré.",
            'createUrl' => can('customers.manage') ? '/clients/creer' : null, 'createLabel' => '+ Nouveau client',
        ]); ?>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <?= sort_header('id', 'ID', $list) ?>
                    <?= sort_header('nom', 'Nom', $list) ?>
                    <?= sort_header('prenom', 'Prénom', $list) ?>
                    <?= sort_header('telephone', 'Téléphone', $list) ?>
                    <?= sort_header('adresse', 'Adresse', $list) ?>
                    <?= sort_header('date', "Date d'inscription", $list) ?>
                    <th scope="col" class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($list['rows'] as $c): ?>
                    <tr>
                        <td><?= (int) $c['id'] ?></td>
                        <td><?= e($c['nom']) ?></td>
                        <td><?= e($c['prenom']) ?></td>
                        <td><?= e($c['telephone'] ?: '—') ?></td>
                        <td><?= e($c['adresse'] ?: '—') ?></td>
                        <td><?= e(fmt_date($c['created_at'])) ?></td>
                        <td class="col-actions">
                            <a class="btn btn-outline btn-sm" href="/clients/<?= (int) $c['id'] ?>">Voir</a>
                            <a class="btn btn-outline btn-sm" href="/clients/<?= (int) $c['id'] ?>/modifier">Modifier</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php partial('pagination', ['list' => $list]); ?>
    <?php endif; ?>

    <div class="list-loading" role="status" aria-live="polite"><span class="spinner"></span> Chargement…</div>
</div>