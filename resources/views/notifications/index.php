<?php use App\Services\NotificationService; ?>
<div class="card list-card">
    <div class="page-head">
        <h1><?= e(t('Notifications')) ?></h1>
        <?php if (unread_notifications() > 0): ?>
            <form method="post" action="/notifications/tout-lire" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline btn-sm"><?= e(t('Tout marquer comme lu')) ?></button>
            </form>
        <?php endif; ?>
    </div>
    <p class="muted"><?= e(t('Vous choisissez les notifications reçues dans « Mes préférences ».')) ?> <a href="/parametres"><?= e(t('Mes préférences')) ?></a></p>

    <?php if (!$notifications): ?>
        <p class="muted"><?= e(t('Aucune notification pour le moment.')) ?></p>
    <?php else: ?>
        <ul class="notif-list">
            <?php foreach ($notifications as $n): $m = NotificationService::render($n); $unread = $n['read_at'] === null; ?>
                <li class="notif<?= $unread ? ' notif-unread' : '' ?>">
                    <form method="post" action="/notifications/<?= (int) $n['id'] ?>/lire">
                        <?= csrf_field() ?>
                        <button type="submit" class="notif-btn">
                            <span class="notif-icon" aria-hidden="true"><?= e($m['icon']) ?></span>
                            <span class="notif-text">
                                <?php if ($unread): ?><span class="sr-only"><?= e(t('Non lue')) ?> : </span><?php endif; ?>
                                <?= e($m['text']) ?>
                                <span class="muted small"><?= e(fmt_date($n['created_at'], true)) ?></span>
                            </span>
                            <?php if ($unread): ?><span class="notif-dot" aria-hidden="true"></span><?php endif; ?>
                        </button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
