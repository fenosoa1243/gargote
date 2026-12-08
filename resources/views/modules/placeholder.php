<div class="card">
    <div class="page-head">
        <h1><?= e($heading) ?></h1>
        <?php if (!empty($actions)): ?>
            <div class="actions">
                <?php foreach ($actions as $a): ?>
                    <a class="btn <?= e($a['class'] ?? 'btn-outline') ?> btn-sm" href="<?= e($a['url']) ?>"><?= e($a['label']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <p class="muted"><?= e($description) ?></p>
    <p class="hint">Accès autorisé pour le rôle <strong><?= e(role_label($user['role'])) ?></strong>.</p>

    <?php if (!empty($formAction)): ?>
        <form method="post" action="<?= e($formAction) ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary btn-sm">Tester l'envoi (provisoire)</button>
        </form>
    <?php endif; ?>

    <?php if (!empty($deleteUrl)): ?>
        <form method="post" action="<?= e($deleteUrl) ?>" class="inline-form" data-confirm="Confirmer la suppression ?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
        </form>
    <?php endif; ?>

    <?php if (!empty($backUrl)): ?>
        <p><a href="<?= e($backUrl) ?>">← Retour</a></p>
    <?php endif; ?>
</div>