<div class="error-page">
    <div class="big-icon">⛔</div>
    <h1>Accès interdit</h1>
    <p class="muted">
        Votre rôle (<strong><?= e(role_label($user['role'])) ?></strong>)
        ne vous autorise pas à accéder à cette page ou à effectuer cette action.
    </p>
    <div class="actions center-actions">
        <a class="btn btn-outline" href="/accueil" data-back>← Page précédente</a>
        <a class="btn btn-primary" href="/accueil">Accueil</a>
    </div>
</div>