<div class="card form-card">
    <h1><?= e(t('Modifier mon profil')) ?></h1>
    <p class="muted"><?= e(t("Les champs marqués d'une * sont obligatoires.")) ?></p>

    <form method="post" action="/profil/modifier" class="form" data-validate data-once novalidate>
        <?= form_fields() ?>
        <div class="row">
            <?= input_field('nom', t('Nom'), old('nom', $user['nom']), ['required' => true, 'maxlength' => 100, 'autocomplete' => 'family-name']) ?>
            <?= input_field('prenom', t('Prénom'), old('prenom', $user['prenom']), ['required' => true, 'maxlength' => 100, 'autocomplete' => 'given-name']) ?>
        </div>
        <?= input_field('email', t('Adresse email'), old('email', $user['email']), [
            'type' => 'email', 'required' => true, 'maxlength' => 190, 'autocomplete' => 'email',
            'hint' => t("Changer d'adresse email demande votre mot de passe actuel."),
        ]) ?>
        <?= input_field('current_password', t('Mot de passe actuel'), '', [
            'type' => 'password', 'autocomplete' => 'current-password',
            'hint' => t("Nécessaire uniquement si vous modifiez l'adresse email."),
        ]) ?>
        <?php partial('form_actions', ['cancel' => '/profil']); ?>
    </form>
</div>
