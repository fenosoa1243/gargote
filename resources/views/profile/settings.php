<?php
$perOptions = ['' => t('Par défaut ({n})', ['n' => \App\Core\Listing::DEFAULT_PER_PAGE])]
    + array_combine(\App\Services\ProfileService::PER_PAGE, array_map(fn ($n) => t('{n} par page', ['n' => $n]), \App\Services\ProfileService::PER_PAGE));
$periodOptions = ['' => t('Par défaut (30 derniers jours)')] + array_map(fn ($l) => t($l), $periods);
$notifC = old('notif_commandes', (string) ($user['notif_commandes'] ?? 1)) === '1';
$notifS = old('notif_stock', (string) ($user['notif_stock'] ?? 1)) === '1';
?>
<div class="card form-card">
    <h1><?= e(t('Mes préférences')) ?></h1>
    <p class="muted"><?= e(t('Ces réglages ne concernent que votre compte.')) ?></p>

    <form method="post" action="/parametres" class="form" data-validate data-once novalidate>
        <?= form_fields() ?>

        <h2 class="section-title"><?= e(t('Affichage')) ?></h2>
        <?= select_field('pref_langue', t('Langue'), \App\Core\I18n::LOCALES, old('pref_langue', (string) ($user['pref_langue'] ?? 'fr'))) ?>
        <p class="hint"><?= e(t("Le menu, le tableau de bord, le profil et les notifications sont traduits ; les autres pages restent en français pour l'instant.")) ?></p>

        <?= select_field('pref_per_page', t('Éléments par page dans les listes'), $perOptions, old('pref_per_page', (string) ($user['pref_per_page'] ?? ''))) ?>

        <?php if (can('dashboard.view')): ?>
            <?= select_field('pref_periode', t("Période du tableau de bord à l'ouverture"), $periodOptions, old('pref_periode', (string) ($user['pref_periode'] ?? ''))) ?>
        <?php endif; ?>

        <h2 class="section-title"><?= e(t('Notifications')) ?></h2>
        <p class="hint"><?= e(t("Elles apparaissent sous la cloche, en haut de la page. Décochez une case pour ne plus les recevoir.")) ?></p>
        <div class="field">
            <label class="check">
                <input type="checkbox" name="notif_commandes" value="1"<?= $notifC ? ' checked' : '' ?>>
                <?= e(t("Quand le statut d'une commande que j'ai saisie change")) ?>
            </label>
        </div>
        <?php if (can('products.manage')): ?>
            <div class="field">
                <label class="check">
                    <input type="checkbox" name="notif_stock" value="1"<?= $notifS ? ' checked' : '' ?>>
                    <?= e(t("Quand un produit atteint son seuil d'alerte de stock")) ?>
                </label>
            </div>
        <?php endif; ?>

        <?php partial('form_actions', ['cancel' => '/profil']); ?>
    </form>
</div>
