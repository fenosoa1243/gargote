<!DOCTYPE html>
<html lang="<?= e(locale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Gargote') ?> – Gargote</title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<a class="skip-link" href="#contenu"><?= e(t('Aller au contenu')) ?></a>
<noscript><div class="noscript-note"><?= e(t("JavaScript est désactivé : l'application reste utilisable, mais les aperçus de totaux et les demandes de confirmation sont indisponibles.")) ?></div></noscript>
<div class="shell">

    <aside class="sidebar" id="sidebar" aria-label="<?= e(t('Navigation principale')) ?>">
        <a class="sidebar-brand" href="/accueil">🍲 Gargote</a>
        <?php foreach (menu_groups() as $group => $items): ?>
            <?php if ($group !== 'Général'): ?><p class="sidebar-group"><?= e(t($group)) ?></p><?php endif; ?>
            <?php foreach ($items as $item): $active = nav_active($item['url']); ?>
                <a href="<?= e($item['url']) ?>" class="nav-link<?= $active ? ' active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                    <span><?= e($item['icon']) ?></span> <?= e(t($item['label'])) ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </aside>
    <div class="sidebar-backdrop" data-sidebar-close></div>

    <div class="main">
        <header class="header">
            <button type="button" class="menu-btn" data-sidebar-toggle aria-controls="sidebar" aria-expanded="false" aria-label="<?= e(t('Ouvrir le menu')) ?>">☰</button>
            <strong class="header-title"><?= e($title ?? '') ?></strong>
            <div class="header-user">
                <a href="/notifications" class="bell" aria-label="<?= e(t('Notifications')) ?><?= unread_notifications() > 0 ? ' (' . unread_notifications() . ' ' . e(t('non lues')) . ')' : '' ?>">
                    <span aria-hidden="true">🔔</span>
                    <?php if (unread_notifications() > 0): ?><span class="bell-count" aria-hidden="true"><?= unread_notifications() > 99 ? '99+' : unread_notifications() ?></span><?php endif; ?>
                </a>
                <a href="/profil" class="user-link">
                    <span class="user-name"><?= e($user['prenom'] . ' ' . $user['nom']) ?></span>
                    <span class="badge"><?= e(role_label($user['role'])) ?></span>
                </a>
                <form method="post" action="/logout" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-sm"><?= e(t('Déconnexion')) ?></button>
                </form>
            </div>
        </header>

        <main class="content" id="contenu" tabindex="-1">
            <?php $crumbs = $breadcrumbs ?? []; ?>
            <?php if ($crumbs): ?>
                <nav class="breadcrumb" aria-label="<?= e(t('Fil d’Ariane')) ?>">
                    <ol>
                        <li><a href="/accueil"><?= e(t('Accueil')) ?></a></li>
                        <?php foreach ($crumbs as $i => $c): $last = ($i === array_key_last($crumbs)); ?>
                            <li<?= $last ? ' aria-current="page"' : '' ?>>
                                <?php if (!$last && !empty($c['url'])): ?>
                                    <a href="<?= e($c['url']) ?>"><?= e($c['label']) ?></a>
                                <?php else: ?>
                                    <?= e($c['label']) ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            <?php endif; ?>

            <?php partial('flash', ['flash' => $flash]); ?>

            <?= $content ?>
        </main>

        <footer class="footer">
            © <?= gmdate('Y') ?> <?= e(config('app.name')) ?> · Connecté en tant que <?= e(role_label($user['role'])) ?>
        </footer>
    </div>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>