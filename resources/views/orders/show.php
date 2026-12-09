<?php
use App\Models\Order;

$oid       = (int) $order['id'];
$hasClient = $order['customer_id'] !== null;
?>
<div class="card">
    <div class="page-head">
        <h1>Commande #<?= $oid ?> <span class="status status-<?= e($order['statut']) ?>"><?= e(Order::STATUTS[$order['statut']] ?? $order['statut']) ?></span></h1>
        <div class="actions">
            <?php if (module_can('commandes', 'edit') && !\App\Models\Order::isLocked((string) $order['statut'])): ?>
                <a class="btn btn-outline btn-sm" href="/commandes/<?= $oid ?>/modifier">Modifier</a>
            <?php endif; ?>
            <a class="btn btn-outline btn-sm" href="/commandes">← Retour aux commandes</a>
        </div>
    </div>

    <?php if ((int) $order['total'] !== $computed): ?>
        <div class="alert alert-error" role="alert">
            Incohérence : le total enregistré (<?= e(ariary($order['total'])) ?>) diffère de la somme des lignes (<?= e(ariary($computed)) ?>).
        </div>
    <?php endif; ?>

    <dl class="details">
        <div><dt>Numéro</dt><dd>#<?= $oid ?></dd></div>
        <div><dt>Client</dt>
            <dd>
                <?php if (!$hasClient): ?>
                    <span class="muted">Client de passage</span>
                <?php else: ?>
                    <?php $cn = full_name($order['client_prenom'], $order['client_nom']); ?>
                    <?php if (module_can('clients', 'show') && $order['client_supprime'] === null): ?>
                        <a href="/clients/<?= (int) $order['customer_id'] ?>"><?= e($cn) ?></a>
                    <?php else: ?>
                        <?= e($cn) ?><?= $order['client_supprime'] !== null ? ' <span class="muted">(supprimé)</span>' : '' ?>
                    <?php endif; ?>
                    <?php if ($order['client_telephone']): ?><br><span class="muted"><?= e($order['client_telephone']) ?></span><?php endif; ?>
                <?php endif; ?>
            </dd>
        </div>
        <div><dt>Employé responsable</dt><dd><?= e(full_name($order['emp_prenom'], $order['emp_nom']) ?: '—') ?></dd></div>
        <div><dt>Date et heure</dt><dd><?= e(fmt_date($order['created_at'], true)) ?></dd></div>
        <div><dt>Articles</dt><dd><?= (int) $items ?></dd></div>
    </dl>
</div>

<div class="card">
    <h2 class="section-title">Produits commandés</h2>
    <?php if (!$lines): ?>
        <p class="muted">Cette commande ne contient aucune ligne.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Produit</th><th>Catégorie</th><th class="num">Quantité</th><th class="num">Prix unitaire</th><th class="num">Sous-total</th></tr>
                </thead>
                <tbody>
                <?php foreach ($lines as $l): ?>
                    <tr>
                        <td>
                            <?php if ($l['produit'] === null): ?>
                                <span class="muted">Produit supprimé</span>
                            <?php elseif (module_can('produits', 'show') && $l['produit_supprime'] === null): ?>
                                <a href="/produits/<?= (int) $l['product_id'] ?>"><?= e($l['produit']) ?></a>
                            <?php else: ?>
                                <?= e($l['produit']) ?><?= $l['produit_supprime'] !== null ? ' <span class="muted">(retiré du catalogue)</span>' : '' ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e($l['categorie'] ?? '—') ?></td>
                        <td class="num"><?= (int) $l['quantite'] ?></td>
                        <td class="num"><?= e(ariary($l['prix_unitaire'])) ?></td>
                        <td class="num"><?= e(ariary($l['sous_total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr><td colspan="4">Montant total</td><td class="num"><?= e(ariary($computed)) ?></td></tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if (module_can('commandes', 'destroy') && $order['statut'] !== 'annulee'): ?>
    <p class="muted danger-zone">Pour supprimer cette commande, annulez-la d'abord.</p>
<?php elseif (module_can('commandes', 'destroy')): ?>
    <form method="post" action="/commandes/<?= $oid ?>/supprimer" data-confirm="Cette commande annulée sera déplacée dans la corbeille. Vous pourrez la restaurer." data-confirm-title="Supprimer cette commande ?" data-confirm-ok="Supprimer" class="danger-zone">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-danger btn-sm">Supprimer cette commande</button>
    </form>
<?php endif; ?>