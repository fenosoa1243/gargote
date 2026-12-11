<div class="card form-card">
    <h1><?= e(t('Changer mon mot de passe')) ?></h1>
    <p class="muted"><?= e(t('Tous les champs sont obligatoires. Vous restez connecté après le changement.')) ?></p>

    <form method="post" action="/profil/mot-de-passe" class="form" data-validate data-once novalidate>
        <?= form_fields() ?>
        <?= input_field('current_password', t('Mot de passe actuel'), '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
        <?= input_field('password', t('Nouveau mot de passe'), '', [
            'type' => 'password', 'required' => true, 'minlength' => 8, 'maxlength' => 72, 'autocomplete' => 'new-password',
            'hint' => t('8 caractères minimum, avec au moins une lettre et un chiffre.'),
        ]) ?>
        <?= input_field('password_confirmation', t('Confirmer le nouveau mot de passe'), '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
        <?php partial('form_actions', ['cancel' => '/profil']); ?>
    </form>
</div>
