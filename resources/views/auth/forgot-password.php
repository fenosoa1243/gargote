<h1>Mot de passe oublié</h1>
<p class="muted">Saisissez votre email, nous vous enverrons un lien de réinitialisation.</p>

<form method="post" action="/forgot-password" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="email">Adresse email</label>
        <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" autofocus>
        <?php if ($m = field_error('email')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Envoyer le lien</button>
</form>

<p class="center muted"><a href="/login">← Retour à la connexion</a></p>