<?php use App\Models\Order; ?>
<div class="card list-card" data-list>
    <div class="page-head">
        <h1>Commandes</h1>
        <?php if (can('orders.create')): ?>
            <a class="btn btn-primary btn-sm" href="/commandes/creer">+ Nouvelle commande</a>
        <?php endif; ?>
    </div>

    <form method="get" action="/commandes" class="toolbar" data-list-form>
        <?php if ((int) get_param('client_id') > 0): ?>
            <input type="hidden" name="client_id" value="<?= (int) get_param('client_id') ?>">
            <p class="hint" style="flex-basis:100%;margin:0">Commandes du client n° <?= (int) get_param('client_id') ?> seulement.</p>
        <?php endif; ?>

        <div class="field-inline grow">
            <label for="q">Recherche</label>
            <input type="search" id="q" name="q" value="<?= e(get_param('q')) ?>" maxlength="100"
                   placeholder="N° de commande, client ou employé" autocomplete="off" data-live-search>
        </div>
        <?= filter_select('statut', 'Statut', Order::STATUTS, 'Tous') ?>
        <div class="field-inline">
            <label for="client">Client</label>
            <input type="search" id="client" name="client" value="<?= e(get_param('client')) ?>" maxlength="100"
                   placeholder="Nom ou téléphone" autocomplete="off" data-live-search>
        </div>
        <div class="field-inline">
            <label for="du">Du</label>
            <input type="date" id="du" name="du" value="<?= e(get_param('du')) ?>" data-auto-submit>
        </div>
        <div class="field-inline">
            <label for="au">Au</label>
            <input type="date" id="au" name="au" value="<?= e(get_param('au')) ?>" data-auto-submit>
        </div>
        <?= per_page_select($list) ?>
        <?= list_hidden($list) ?>
        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <?= list_reset_link() ?>
    </form>

    <?php if ($list['total'] === 0): ?>
        <?php partial('empty', [
            'list' => $list, 'emptyTitle' => 'Aucune commande',
            'emptyText' => "Aucune commande n'a encore été enregistrée.",
            'createUrl' => can('orders.create') ? '/commandes/creer' : null, 'createLabel' => '+ Nouvelle commande',
        ]); ?>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <?= sort_header('id', 'N°', $list) ?>
                    <?= sort_header('client', 'Client', $list) ?>
                    <?= sort_header('date', 'Date', $list) ?>
                    <?= sort_header('total', 'Montant total', $list, 'num') ?>
                    <?= sort_header('statut', 'Statut', $list) ?>
                    <?= sort_header('employe', 'Employé responsable', $list) ?>
                    <th scope="col" class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($list['rows'] as $o): ?>
                    <tr>
                        <td>#<?= (int) $o['id'] ?></td>
                        <td>
                            <?php if ($o['customer_id'] !== null): ?>
                                <?= e(trim($o['client_prenom'] . ' ' . $o['client_nom'])) ?>
                            <?php else: ?>
                                <span class="muted">Client de passage</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(fmt_date($o['created_at'], true)) ?></td>
                        <td class="num"><?= e(ariary($o['total'])) ?></td>
                        <td><span class="status status-<?= e($o['statut']) ?>"><?= e(Order::STATUTS[$o['statut']] ?? $o['statut']) ?></span></td>
                        <td><?= e(trim(($o['emp_prenom'] ?? '') . ' ' . ($o['emp_nom'] ?? '')) ?: '—') ?></td>
                        <td class="col-actions">
                            <a class="btn btn-outline btn-sm" href="/commandes/<?= (int) $o['id'] ?>">Voir</a>
                            <?php if (can('orders.update') && !\App\Models\Order::isLocked((string) $o['statut'])): ?>
                                <a class="btn btn-outline btn-sm" href="/commandes/<?= (int) $o['id'] ?>/modifier">Modifier</a>
                            <?php endif; ?>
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