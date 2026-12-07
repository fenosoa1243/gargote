<h1>Créer un compte</h1>
<p class="muted">Quelques informations suffisent pour commencer.</p>

<form method="post" action="/register" novalidate>
    <?= csrf_field() ?>

    <div class="row">
        <div class="field">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" value="<?= e(old('nom')) ?>" required maxlength="100" autocomplete="family-name">
            <?php if ($m = field_error('nom')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="prenom">Prénom</label>
            <input type="text" id="prenom" name="prenom" value="<?= e(old('prenom')) ?>" required maxlength="100" autocomplete="given-name">
            <?php if ($m = field_error('prenom')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="field">
        <label for="email">Adresse email</label>
        <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email">
        <?php if ($m = field_error('email')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>
    </div>

    <div class="field">
        <label for="password">Mot de passe</label>
        <div class="input-group">
            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            <button type="button" class="toggle" data-toggle-password="password">Afficher</button>
        </div>
        <p class="hint">8 caractères minimum, avec au moins une lettre et un chiffre.</p>
        <?php if ($m = field_error('password')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>
    </div>

    <div class="field">
        <label for="password_confirmation">Confirmer le mot de passe</label>
        <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
    </div>

    <button type="submit" class="btn btn-primary btn-block">S'inscrire</button>
</form>

<p class="center muted">Déjà inscrit ? <a href="/login">Se connecter</a></p>