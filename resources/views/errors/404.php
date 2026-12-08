<div class="error-page">
    <div class="big-icon">🔍</div>
    <h1><?= e($heading ?? 'Page introuvable') ?></h1>
    <p class="muted"><?= e($message ?? "La page demandée n'existe pas ou a été déplacée.") ?></p>
    <div class="actions center-actions">
        <?php if (!empty($backUrl)): ?>
            <a class="btn btn-outline" href="<?= e($backUrl) ?>"><?= e($backLabel ?? '← Retour') ?></a>
        <?php else: ?>
            <a class="btn btn-outline" href="/" data-back>← Page précédente</a>
        <?php endif; ?>
        <a class="btn btn-primary" href="/">Accueil</a>
    </div>
</div>