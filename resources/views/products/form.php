<?php
$isEdit = $product !== null;
$dispo  = old('disponible', (string) ($product['disponible'] ?? 1)) === '1';
?>
<div class="card form-card">
    <h1><?= $isEdit ? 'Modifier le produit' : 'Nouveau plat ou boisson' ?></h1>
    <p class="muted">Les champs marqués d'une <span class="req">*</span> sont obligatoires.</p>

    <?php if (!$categories): ?>
        <div class="alert alert-info">Aucune catégorie n'existe encore. <a href="/categories/creer">Créez-en une d'abord</a>.</div>
    <?php endif; ?>

    <form method="post" action="<?= e($action) ?>" class="form" data-validate data-once novalidate>
        <?= form_fields() ?>

        <?= input_field('nom', 'Nom', old('nom', $product['nom'] ?? ''),
            ['required' => true, 'minlength' => 2, 'maxlength' => 100]) ?>

        <?= input_field('description', 'Description', old('description', $product['description'] ?? ''),
            ['type' => 'textarea', 'rows' => 4, 'maxlength' => 1000, 'hint' => 'Facultatif : ingrédients, accompagnement, taille…']) ?>

        <div class="row">
            <?= select_field('category_id', 'Catégorie', $categories, old('category_id', (string) ($product['category_id'] ?? '')),
                ['required' => true, 'placeholder' => '— Choisir une catégorie —']) ?>
            <?= select_field('type', 'Type', ['plat' => 'Plat', 'boisson' => 'Boisson'],
                old('type', $product['type'] ?? 'plat'), ['required' => true]) ?>
        </div>

        <?= input_field('prix', 'Prix (Ariary)', old('prix', isset($product) ? (string) $product['prix'] : ''), [
            'type' => 'number', 'required' => true, 'min' => 1, 'max' => 10000000, 'step' => 1, 'inputmode' => 'numeric',
            'hint' => 'Nombre entier, sans décimales (exemple : 7500).',
        ]) ?>

 <div class="row">
            <?= input_field('stock', 'Stock (quantité en réserve)', old('stock', isset($product['stock']) ? (string) $product['stock'] : ''), [
                'type' => 'number', 'min' => 0, 'max' => 999999, 'step' => 1, 'inputmode' => 'numeric',
                'hint' => 'Laissez vide si vous ne suivez pas le stock de ce produit. Sinon, il diminue à chaque commande et remonte si elle est annulée.',
            ]) ?>
            <?= input_field('seuil_alerte', "Seuil d'alerte", old('seuil_alerte', (string) ($product['seuil_alerte'] ?? 5)), [
                'type' => 'number', 'min' => 0, 'max' => 999999, 'step' => 1, 'inputmode' => 'numeric',
                'hint' => 'Une alerte « stock bas » apparaît quand le stock atteint ce nombre.',
            ]) ?>
        </div>

        <div class="field">
            <label class="check">
                <input type="checkbox" name="disponible" value="1"<?= $dispo ? ' checked' : '' ?>>
                Disponible à la vente
            </label>
            <p class="hint">Un produit indisponible n'apparaît plus dans les nouvelles commandes.</p>
        </div>

        <?php partial('form_actions', ['cancel' => $cancelUrl]); ?>
    </form>
</div>