<div class="card center">
    <div class="big-icon">⛔</div>
    <h1>Accès interdit</h1>
    <p class="muted">
        Votre rôle (<strong><?= e(role_label($user['role'])) ?></strong>)
        ne vous autorise pas à accéder à cette page ou à effectuer cette action.
    </p>
    <a class="btn btn-primary" href="/accueil">Retour à l'accueil</a>
</div>