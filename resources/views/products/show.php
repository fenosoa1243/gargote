<?php $pid = (int) $product['id']; ?>
<div class="card">
    <div class="page-head">
        <h1><?= e($product['nom']) ?></h1>
        <div class="actions">
            <?php if (module_can('produits', 'edit')): ?>
                <a class="btn btn-outline btn-sm" href="/produits/<?= $pid ?>/modifier">Modifier</a>
            <?php endif; ?>
            <a class="btn btn-outline btn-sm" href="/produits">← Retour aux produits</a>
        </div>
    </div>

    <dl class="details">
        <div><dt>Nom du plat</dt><dd><?= e($product['nom']) ?></dd></div>
        <div><dt>Catégorie</dt>
            <dd>
                <?php if ($product['categorie'] === null): ?>—
                <?php elseif (module_can('categories', 'show') && $product['categorie_supprimee'] === null): ?>
                    <a href="/categories/<?= (int) $product['category_id'] ?>"><?= e($product['categorie']) ?></a>
                <?php else: ?><?= e($product['categorie']) ?><?php endif; ?>
            </dd>
        </div>
        <div><dt>Type</dt><dd><?= $product['type'] === 'boisson' ? 'Boisson' : 'Plat' ?></dd></div>
        <div><dt>Prix</dt><dd><?= e(ariary($product['prix'])) ?></dd></div>
        <div><dt>Disponibilité</dt>
            <dd>
                <?php if ((int) $product['disponible'] === 1): ?>
                    <span class="status status-ok">Disponible</span>
                <?php else: ?>
                    <span class="status status-danger">Indisponible</span>
                <?php endif; ?>
            </dd>
        </div>
        <div><dt>Stock</dt><dd>
            <?php if ($product['stock'] === null): ?>
                <span class="muted">Non suivi</span>
            <?php elseif ((int) $product['stock'] === 0): ?>
                <span class="stock-out">0 : rupture de stock</span>
            <?php elseif ((int) $product['stock'] <= (int) $product['seuil_alerte']): ?>
                <span class="stock-low"><?= (int) $product['stock'] ?> : stock bas</span> <span class="muted small">(seuil d'alerte : <?= (int) $product['seuil_alerte'] ?>)</span>
            <?php else: ?>
                <?= (int) $product['stock'] ?> <span class="muted small">(seuil d'alerte : <?= (int) $product['seuil_alerte'] ?>)</span>
            <?php endif; ?>
        </dd></div>
        <div><dt>Créé le</dt><dd><?= e(fmt_date($product['created_at'])) ?></dd></div>
        <div><dt>Modifié le</dt><dd><?= e(fmt_date($product['updated_at'])) ?></dd></div>
    </dl>

    <h2 class="section-title">Description</h2>
    <p class="<?= $product['description'] ? '' : 'muted' ?>"><?= nl2br(e($product['description'] ?: 'Aucune description.')) ?></p>
</div>

<h2 class="section-title">Ventes (hors commandes annulées)</h2>
<div class="stats">
    <div class="stat"><div class="value"><?= (int) $stats['nb_commandes'] ?></div><div class="label">Commandes contenant ce produit</div></div>
    <div class="stat"><div class="value"><?= (int) $stats['quantite'] ?></div><div class="label">Quantité vendue</div></div>
    <div class="stat"><div class="value"><?= e(ariary($stats['chiffre_affaires'])) ?></div><div class="label">Chiffre d'affaires</div></div>
    <div class="stat"><div class="value"><?= e(fmt_date($stats['derniere'])) ?></div><div class="label">Dernière vente</div></div>
</div>

<?php if (module_can('produits', 'destroy')): ?>
    <form method="post" action="/produits/<?= $pid ?>/supprimer" data-confirm="Ce produit sera déplacé dans la corbeille. Les anciennes commandes gardent son prix historique et vous pourrez le restaurer." data-confirm-title="Supprimer ce produit ?" data-confirm-ok="Supprimer" class="danger-zone">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-danger btn-sm">Supprimer ce produit</button>
    </form>
<?php endif; ?>