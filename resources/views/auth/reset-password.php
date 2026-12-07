<?php if (!$tokenValid): ?>
    <h1>Lien invalide</h1>
    <p class="muted">Ce lien de réinitialisation est invalide ou expiré.</p>
    <a class="btn btn-primary btn-block" href="/forgot-password">Refaire une demande</a>
<?php else: ?>
    <h1>Nouveau mot de passe</h1>
    <p class="muted">Choisissez un nouveau mot de passe.</p>

    <form method="post" action="/reset-password" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <div class="field">
            <label for="password">Nouveau mot de passe</label>
            <div class="input-group">
                <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" autofocus>
                <button type="button" class="toggle" data-toggle-password="password">Afficher</button>
            </div>
            <p class="hint">8 caractères minimum, avec au moins une lettre et un chiffre.</p>
            <?php if ($m = field_error('password')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-primary btn-block">Enregistrer</button>
    </form>
<?php endif; ?>