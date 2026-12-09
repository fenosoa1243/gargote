<?php
$cid  = (int) $customer['id'];
$name = full_name($customer['prenom'], $customer['nom']);
?>
<div class="card">
    <div class="page-head">
        <h1><?= e($name) ?></h1>
        <div class="actions">
            <?php if (module_can('clients', 'edit')): ?>
                <a class="btn btn-outline btn-sm" href="/clients/<?= $cid ?>/modifier">Modifier</a>
            <?php endif; ?>
            <a class="btn btn-outline btn-sm" href="/clients">← Retour aux clients</a>
        </div>
    </div>

    <dl class="details">
        <div><dt>Nom</dt><dd><?= e($customer['nom']) ?></dd></div>
        <div><dt>Prénom</dt><dd><?= e($customer['prenom'] ?: '—') ?></dd></div>
        <div><dt>Téléphone</dt>
            <dd>
                <?php if ($customer['telephone']): ?>
                    <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $customer['telephone'])) ?>"><?= e($customer['telephone']) ?></a>
                <?php else: ?>—<?php endif; ?>
            </dd>
        </div>
        <div><dt>Adresse</dt><dd><?= e($customer['adresse'] ?: '—') ?></dd></div>
        <div><dt>Client depuis le</dt><dd><?= e(fmt_date($customer['created_at'])) ?></dd></div>
    </dl>
</div>

<div class="stats">
    <div class="stat">
        <div class="value"><?= (int) $stats['nb'] ?></div>
        <div class="label">Commande<?= $stats['nb'] > 1 ? 's' : '' ?><?= $stats['nb_annulees'] > 0 ? ' (dont ' . (int) $stats['nb_annulees'] . ' annulée' . ($stats['nb_annulees'] > 1 ? 's' : '') . ')' : '' ?></div>
    </div>
    <div class="stat">
        <div class="value"><?= e(ariary($stats['montant'])) ?></div>
        <div class="label">Montant total (hors commandes annulées)</div>
    </div>
    <div class="stat">
        <div class="value"><?= e(fmt_date($stats['derniere'])) ?></div>
        <div class="label">Dernière commande</div>
    </div>
</div>

<div class="card">
    <h2 class="section-title">Historique des commandes</h2>

    <?php if (!$orders): ?>
        <p class="muted">Ce client n'a pas encore passé de commande.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>N°</th><th>Date</th><th class="num">Montant</th><th>Statut</th><th class="col-actions">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?= (int) $o['id'] ?></td>
                        <td><?= e(fmt_date($o['created_at'], true)) ?></td>
                        <td class="num"><?= e(ariary($o['total'])) ?></td>
                        <td><span class="status status-<?= e($o['statut']) ?>"><?= e(App\Models\Order::STATUTS[$o['statut']] ?? $o['statut']) ?></span></td>
                        <td class="col-actions"><a class="btn btn-outline btn-sm" href="/commandes/<?= (int) $o['id'] ?>">Voir</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($stats['nb'] > count($orders)): ?>
            <p><a href="/commandes?client_id=<?= $cid ?>">Voir les <?= (int) $stats['nb'] ?> commandes de ce client →</a></p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if (module_can('clients', 'destroy')): ?>
    <form method="post" action="/clients/<?= $cid ?>/supprimer" data-confirm="Ce client sera déplacé dans la corbeille. Ses commandes terminées restent dans l’historique et vous pourrez le restaurer." data-confirm-title="Supprimer ce client ?" data-confirm-ok="Supprimer" class="danger-zone">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-danger btn-sm">Supprimer ce client</button>
    </form>
<?php endif; ?>