<div class="error-page">
    <div class="big-icon">⚠️</div>
    <h1>Une erreur est survenue</h1>
    <p class="muted">Le problème a été enregistré. Veuillez réessayer dans un instant.</p>
    <?php if (!empty($reference)): ?>
        <p class="muted">Si le problème persiste, communiquez ce code à l'administrateur : <strong class="incident-ref"><?= e($reference) ?></strong></p>
    <?php endif; ?>
    <?php if (!empty($details)): ?>
        <pre class="debug"><?= e($details) ?></pre>
    <?php endif; ?>
    <div class="actions center-actions">
        <a class="btn btn-primary" href="/">Retour à l'accueil</a>
    </div>
</div>