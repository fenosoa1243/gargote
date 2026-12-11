<div class="card list-card" data-list>
    <div class="page-head">
        <h1>Plats et boissons</h1>
        <?php if (can('products.manage')): ?>
            <a class="btn btn-primary btn-sm" href="/produits/creer">+ Nouveau plat</a>
        <?php endif; ?>
    </div>

    <form method="get" action="/produits" class="toolbar" data-list-form>
        <div class="field-inline grow">
            <label for="q">Recherche</label>
            <input type="search" id="q" name="q" value="<?= e(get_param('q')) ?>" maxlength="100"
                   placeholder="Nom du plat, catégorie ou n°" autocomplete="off" data-live-search>
        </div>
        <?= filter_select('categorie', 'Catégorie', $categories, 'Toutes') ?>
        <?= filter_select('type', 'Type', ['plat' => 'Plat', 'boisson' => 'Boisson']) ?>
        <?= filter_select('dispo', 'Disponibilité', ['oui' => 'Disponible', 'non' => 'Indisponible'], 'Toutes') ?>
        <?= filter_select('stock', 'Stock', ['bas' => 'Stock bas', 'rupture' => 'Rupture', 'suivi' => 'Stock suivi'], 'Tous') ?>
        <?= per_page_select($list) ?>
        <?= list_hidden($list) ?>
        <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
        <?= list_reset_link() ?>
    </form>

    <?php if ($list['total'] === 0): ?>
        <?php partial('empty', [
            'list' => $list, 'emptyTitle' => 'Aucun plat',
            'emptyText' => "Le catalogue est vide pour l'instant.",
            'createUrl' => can('products.manage') ? '/produits/creer' : null, 'createLabel' => '+ Nouveau plat',
        ]); ?>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <?= sort_header('id', 'ID', $list) ?>
                    <?= sort_header('nom', 'Nom du plat', $list) ?>
                    <?= sort_header('categorie', 'Catégorie', $list) ?>
                    <?= sort_header('type', 'Type', $list) ?>
                    <?= sort_header('prix', 'Prix (Ar)', $list, 'num') ?>
                    <?= sort_header('stock', 'Stock', $list, 'num') ?>
                    <?= sort_header('dispo', 'Disponibilité', $list) ?>
                    <th scope="col" class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($list['rows'] as $p): ?>
                    <tr>
                        <td><?= (int) $p['id'] ?></td>
                        <td><?= e($p['nom']) ?></td>
                        <td><?= e($p['categorie'] ?? '—') ?></td>
                        <td><?= $p['type'] === 'boisson' ? 'Boisson' : 'Plat' ?></td>
                        <td class="num"><?= e(ariary($p['prix'])) ?></td>
                        <td class="num">
                            <?php if ($p['stock'] === null): ?>
                                <span class="muted" title="Stock non suivi">—</span>
                            <?php elseif ((int) $p['stock'] === 0): ?>
                                <span class="stock-out">0 · rupture</span>
                            <?php elseif ((int) $p['stock'] <= (int) $p['seuil_alerte']): ?>
                                <span class="stock-low"><?= (int) $p['stock'] ?> · bas</span>
                            <?php else: ?>
                                <?= (int) $p['stock'] ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int) $p['disponible'] === 1): ?>
                                <span class="status status-ok">Disponible</span>
                            <?php else: ?>
                                <span class="status status-danger">Indisponible</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-actions">
                            <a class="btn btn-outline btn-sm" href="/produits/<?= (int) $p['id'] ?>">Voir</a>
                            <a class="btn btn-outline btn-sm" href="/produits/<?= (int) $p['id'] ?>/modifier">Modifier</a>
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