<h1>Connexion</h1>
<p class="muted">Accédez à votre espace de gestion.</p>

<form method="post" action="/login" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="email">Adresse email</label>
        <input type="email" id="email" name="email" value="<?= e(old('email')) ?>"
               required autocomplete="email" autofocus>
    </div>

    <div class="field">
        <label for="password">Mot de passe</label>
        <div class="input-group">
            <input type="password" id="password" name="password" required autocomplete="current-password">
            <button type="button" class="toggle" data-toggle-password="password">Afficher</button>
        </div>
    </div>

    <p class="right"><a href="/forgot-password">Mot de passe oublié ?</a></p>

    <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
</form>

<p class="center muted">Pas encore de compte ? <a href="/register">Créer un compte</a></p>