<?php
use App\Models\Order;

$isEdit = $order !== null;
$rows   = old_lines() ?? $lines;
if (!$rows) {
    $rows = [['product_id' => '', 'quantite' => '1']];
}

$groups = [];
foreach ($products as $p) {
    $groups[$p['categorie'] ?? 'Sans catégorie'][] = $p;
}
$keepIds = array_map('intval', array_merge($keepIds, array_column($rows, 'product_id')));

$selectedCustomer = old('customer_id', (string) ($order['customer_id'] ?? ''));
$shared = ['groups' => $groups, 'keepIds' => $keepIds];
?>
<div class="card form-card wide">
    <h1><?= $isEdit ? 'Modifier la commande n° ' . (int) $order['id'] : 'Nouvelle commande' ?></h1>
    <p class="muted">
        Le total affiché est un aperçu : il est recalculé par le serveur à partir des prix enregistrés.
        <?php if ($isEdit): ?>Les produits déjà présents conservent le prix d'origine de la commande.<?php endif; ?>
    </p>

    <form method="post" action="<?= e($action) ?>" class="form" data-validate data-once data-order-form novalidate
          <?php if ($isEdit): ?>data-confirm="Une commande annulée ne compte plus dans les ventes et ne peut plus être modifiée." data-confirm-title="Annuler cette commande ?" data-confirm-ok="Annuler la commande" data-confirm-field="statut" data-confirm-value="annulee"<?php endif; ?>
          data-kept-prices="<?= e(json_encode($keptPrices, JSON_FORCE_OBJECT)) ?>">
        <?= form_fields() ?>

        <?php if ($statusOnly): ?>
        <p><strong>Client :</strong> <?= e(full_name($order['client_prenom'] ?? '', $order['client_nom'] ?? 'Client de passage')) ?></p>
        <?php else: ?>
        <div class="field">
            <label for="f_customer_id">Client</label>
            <input type="search" id="customer-filter" class="customer-filter" autocomplete="off"
                   placeholder="Filtrer la liste (nom ou téléphone)…" aria-label="Filtrer les clients">
            <select name="customer_id" id="f_customer_id"<?= ($isEdit && empty($order['customer_id'])) ? '' : ' required' ?><?= field_error('customer_id') ? ' aria-invalid="true" aria-describedby="f_customer_id-error"' : '' ?>>
                <option value=""><?= $isEdit && empty($order['customer_id']) ? 'Client de passage (ancienne commande)' : '— Sélectionner un client —' ?></option>
                <?php foreach ($customers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= (string) $c['id'] === $selectedCustomer ? ' selected' : '' ?>>
                        <?= e(full_name($c['prenom'], $c['nom'])
                            . ($c['telephone'] ? ' — ' . $c['telephone'] : '')
                            . ($c['deleted_at'] !== null ? ' (supprimé)' : '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= error_box('customer_id', 'f_customer_id') ?>
        </div>
        <?php endif; ?>

        <?php if ($isEdit): ?>
            <?= select_field('statut', 'Statut', Order::allowedStatuts((string) $order['statut']), old('statut', $order['statut']), ['required' => true]) ?>
        <?php endif; ?>

        <?php if ($statusOnly): ?>
        <h2 class="section-title">Produits commandés</h2>
        <p class="muted">Cette commande est lancée : seuls son statut peut évoluer. Les produits et les prix sont figés.</p>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Produit</th><th class="num">Prix unitaire</th><th class="num">Quantité</th><th class="num">Sous-total</th></tr></thead>
                <tbody>
                <?php foreach ($orderLines as $l): ?>
                    <tr><td><?= e((string) ($l['produit'] ?? 'Produit supprimé')) ?></td>
                        <td class="num"><?= e(ariary((int) $l['prix_unitaire'])) ?></td>
                        <td class="num"><?= (int) $l['quantite'] ?></td>
                        <td class="num"><?= e(ariary((int) $l['sous_total'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><td colspan="3">Montant total</td><td class="num"><?= e(ariary((int) $order['total'])) ?></td></tr></tfoot>
            </table>
        </div>
        <?php else: ?>
        <h2 class="section-title">Produits commandés</h2>
        <?= error_box('lines', 'lines') ?>
        <p class="field-error" id="lines-error" role="alert" hidden></p>

        <div class="table-wrap">
            <table class="table lines-table">
                <thead>
                <tr>
                    <th>Produit</th><th class="num">Prix unitaire</th><th>Quantité</th>
                    <th class="num">Sous-total</th><th><span class="sr-only">Retirer</span></th>
                </tr>
                </thead>
                <tbody id="lines-body" data-next-index="<?= count($rows) ?>" data-max-lines="30">
                <?php foreach ($rows as $i => $row): ?>
                    <?php partial('order_line', $shared + ['i' => $i, 'pid' => $row['product_id'] ?? '', 'qty' => $row['quantite'] ?? '1']); ?>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr><td colspan="3">Montant total</td><td class="num" id="order-total">0 Ar</td><td></td></tr>
                </tfoot>
            </table>
        </div>

        <button type="button" class="btn btn-outline btn-sm" id="add-line">+ Ajouter un produit</button>

        <template id="line-template">
            <?php partial('order_line', $shared + ['i' => '__i__', 'pid' => '', 'qty' => '1']); ?>
        </template>

        <?php endif; ?>

        <?php partial('form_actions', ['cancel' => $cancelUrl]); ?>
    </form>
</div>