<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Gargote') ?> – Gargote</title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<header class="topbar">
    <a class="topbar-brand" href="/accueil">🍲 Gargote</a>
    <div class="topbar-user">
        <span><?= e($user['prenom'] . ' ' . $user['nom']) ?>
            <span class="badge"><?= e(role_label($user['role'])) ?></span></span>
        <form method="post" action="/logout">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline btn-sm">Déconnexion</button>
        </form>
    </div>
</header>

<nav class="nav" aria-label="Navigation principale">
    <?php foreach (menu_items() as $item): ?>
        <a href="<?= e($item['url']) ?>" class="<?= nav_active($item['url']) ? 'active' : '' ?>">
            <?= e($item['icon']) ?> <?= e($item['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>

<main class="container">
    <?php foreach (['success', 'error', 'info'] as $type): ?>
        <?php if (!empty($flash[$type])): ?>
            <div class="alert alert-<?= $type ?>" role="alert"><?= e($flash[$type]) ?></div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?= $content ?>
</main>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>