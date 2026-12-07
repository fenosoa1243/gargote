<div class="card">
    <h1><?= e($heading) ?></h1>
    <p class="muted"><?= e($description) ?></p>
    <p class="hint">Accès autorisé pour le rôle <strong><?= e(role_label($user['role'])) ?></strong>.</p>
</div>