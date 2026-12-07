<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Gargote') ?> – Gargote</title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth-body">
<main class="auth-wrapper">
    <aside class="auth-brand">
        <div class="brand-logo">🍲</div>
        <h2>Gargote</h2>
        <p>Gérez vos clients, vos plats et vos commandes simplement, au quotidien.</p>
    </aside>

    <section class="auth-panel">
        <?php foreach (['success', 'error', 'info'] as $type): ?>
            <?php if (!empty($flash[$type])): ?>
                <div class="alert alert-<?= $type ?>" role="alert"><?= e($flash[$type]) ?></div>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if (!empty($flash['dev'])): ?>
            <div class="alert alert-dev">
                <strong>Mode local :</strong> lien de réinitialisation (normalement envoyé par email) :<br>
                <a href="<?= e($flash['dev']) ?>"><?= e($flash['dev']) ?></a>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </section>
</main>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>