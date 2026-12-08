<div class="empty-state">
    <?php if ($list['filtered']): ?>
        <div class="big-icon">🔎</div>
        <h2>Aucun résultat</h2>
        <p class="muted">Aucun élément ne correspond à votre recherche ou à vos filtres.</p>
        <?= list_reset_link() ?>
    <?php else: ?>
        <div class="big-icon">📭</div>
        <h2><?= e($emptyTitle) ?></h2>
        <p class="muted"><?= e($emptyText) ?></p>
        <?php if (!empty($createUrl)): ?>
            <a class="btn btn-primary btn-sm" href="<?= e($createUrl) ?>"><?= e($createLabel) ?></a>
        <?php endif; ?>
    <?php endif; ?>
</div>