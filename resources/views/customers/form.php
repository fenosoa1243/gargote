<?php $isEdit = $customer !== null; ?>
<div class="card form-card">
    <h1><?= $isEdit ? 'Modifier le client' : 'Nouveau client' ?></h1>
    <p class="muted">Les champs marqués d'une <span class="req">*</span> sont obligatoires.</p>

    <form method="post" action="<?= e($action) ?>" class="form" data-validate data-once novalidate>
        <?= form_fields() ?>

        <div class="row">
            <?= input_field('nom', 'Nom', old('nom', $customer['nom'] ?? ''),
                ['required' => true, 'maxlength' => 100, 'autocomplete' => 'family-name']) ?>
            <?= input_field('prenom', 'Prénom', old('prenom', $customer['prenom'] ?? ''),
                ['maxlength' => 100, 'autocomplete' => 'given-name']) ?>
        </div>

        <?= input_field('telephone', 'Téléphone', old('telephone', $customer['telephone'] ?? ''), [
            'type' => 'tel', 'inputmode' => 'tel', 'maxlength' => 25, 'autocomplete' => 'tel',
            'pattern' => '\+?[0-9 .\-()]{9,25}',
            'patternMessage' => 'Numéro invalide (exemple : 034 12 345 67).',
            'hint' => 'Facultatif. Exemple : 034 12 345 67 ou +261 34 12 345 67.',
        ]) ?>

        <?= input_field('adresse', 'Adresse', old('adresse', $customer['adresse'] ?? ''),
            ['maxlength' => 255, 'autocomplete' => 'street-address']) ?>

        <?php partial('form_actions', ['cancel' => $cancelUrl]); ?>
    </form>
</div>