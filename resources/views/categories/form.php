<?php $isEdit = $category !== null; ?>
<div class="card form-card">
    <h1><?= $isEdit ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h1>
    <p class="muted">Les champs marqués d'une <span class="req">*</span> sont obligatoires.</p>

    <form method="post" action="<?= e($action) ?>" class="form" data-validate data-once novalidate>
        <?= form_fields() ?>

        <?= input_field('nom', 'Nom', old('nom', $category['nom'] ?? ''),
            ['required' => true, 'minlength' => 2, 'maxlength' => 100, 'hint' => 'Doit être unique (Plats, Boissons, Desserts…).']) ?>

        <?= input_field('description', 'Description', old('description', $category['description'] ?? ''),
            ['type' => 'textarea', 'rows' => 4, 'maxlength' => 500, 'hint' => 'Facultatif, 500 caractères maximum.']) ?>

        <?php partial('form_actions', ['cancel' => $cancelUrl]); ?>
    </form>
</div>