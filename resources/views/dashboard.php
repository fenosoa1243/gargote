<div class="card">
    <h1>Bonjour <?= e($user['prenom']) ?> 👋</h1>
    <p class="muted">
        Vous êtes connecté avec le rôle <strong><?= e($user['role']) ?></strong>.
        L'authentification fonctionne
    </p>
</div>