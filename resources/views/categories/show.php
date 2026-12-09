<?php $cid = (int) $category['id']; ?>
<div class="card">
    <div class="page-head">
        <h1><?= e($category['nom']) ?></h1>
        <div class="actions">
            <?php if (module_can('categories', 'edit')): ?>
                <a class="btn btn-outline btn-sm" href="/categories/<?= $cid ?>/modifier">Modifier</a>
            <?php endif; ?>
            <a class="btn btn-outline btn-sm" href="/categories">← Retour aux catégories</a>
        </div>
    </div>

    <dl class="details">
        <div><dt>Description</dt><dd><?= e($category['description'] ?: '—') ?></dd></div>
        <div><dt>Nombre de produits</dt><dd><?= (int) $category['nb_produits'] ?></dd></div>
        <div><dt>Créée le</dt><dd><?= e(fmt_date($category['created_at'])) ?></dd></div>
    </dl>
</div>

<div class="card">
    <h2 class="section-title">Produits de cette catégorie</h2>
    <?php if (!$products): ?>
        <p class="muted">Aucun produit dans cette catégorie.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nom</th><th>Type</th><th class="num">Prix</th><th>Disponibilité</th></tr></thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <?php if (module_can('produits', 'show')): ?>
                                <a href="/produits/<?= (int) $p['id'] ?>"><?= e($p['nom']) ?></a>
                            <?php else: ?><?= e($p['nom']) ?><?php endif; ?>
                        </td>
                        <td><?= $p['type'] === 'boisson' ? 'Boisson' : 'Plat' ?></td>
                        <td class="num"><?= e(ariary($p['prix'])) ?></td>
                        <td><?= (int) $p['disponible'] === 1 ? '<span class="status status-ok">Disponible</span>' : '<span class="status status-danger">Indisponible</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($category['nb_produits'] > count($products)): ?>
            <p class="hint">Les <?= count($products) ?> premiers produits sur <?= (int) $category['nb_produits'] ?>.
                <a href="/produits?categorie=<?= $cid ?>">Tout voir →</a></p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if (module_can('categories', 'destroy')): ?>
    <form method="post" action="/categories/<?= $cid ?>/supprimer" data-confirm="Cette catégorie sera déplacée dans la corbeille. Vous pourrez la restaurer." data-confirm-title="Supprimer cette catégorie ?" data-confirm-ok="Supprimer" class="danger-zone">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-danger btn-sm">Supprimer cette catégorie</button>
    </form>
<?php endif; ?>