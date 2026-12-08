<div class="card list-card" data-list>
    <div class="page-head">
        <h1>Catégories</h1>
        <?php if (can('categories.manage')): ?>
            <a class="btn btn-primary btn-sm" href="/categories/creer">+ Nouvelle catégorie</a>
        <?php endif; ?>
    </div>

    <form method="get" action="/categories" class="toolbar" data-list-form>
        <div class="field-inline grow">
            <label for="q">Recherche</label>
            <input type="search" id="q" name="q" value="<?= e(get_param('q')) ?>" maxlength="100"
                   placeholder="Nom ou description" autocomplete="off" data-live-search>
        </div>
        <?= per_page_select($list) ?>
        <?= list_hidden($list) ?>
        <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
        <?= list_reset_link() ?>
    </form>

    <?php if ($list['total'] === 0): ?>
        <?php partial('empty', [
            'list' => $list, 'emptyTitle' => 'Aucune catégorie',
            'emptyText' => "Créez d'abord des catégories pour classer vos plats et boissons.",
            'createUrl' => can('categories.manage') ? '/categories/creer' : null, 'createLabel' => '+ Nouvelle catégorie',
        ]); ?>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <?= sort_header('id', 'ID', $list) ?>
                    <?= sort_header('nom', 'Nom', $list) ?>
                    <th scope="col">Description</th>
                    <?= sort_header('produits', 'Produits', $list, 'num') ?>
                    <?= sort_header('date', 'Créée le', $list) ?>
                    <th scope="col" class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($list['rows'] as $c): ?>
                    <tr>
                        <td><?= (int) $c['id'] ?></td>
                        <td><?= e($c['nom']) ?></td>
                        <td><?= e(mb_strimwidth((string) $c['description'], 0, 80, '…') ?: '—') ?></td>
                        <td class="num"><?= (int) $c['nb_produits'] ?></td>
                        <td><?= e(fmt_date($c['created_at'])) ?></td>
                        <td class="col-actions">
                            <a class="btn btn-outline btn-sm" href="/categories/<?= (int) $c['id'] ?>">Voir</a>
                            <a class="btn btn-outline btn-sm" href="/categories/<?= (int) $c['id'] ?>/modifier">Modifier</a>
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