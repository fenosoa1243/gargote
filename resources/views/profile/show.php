<div class="card">
    <div class="page-head">
        <h1><?= e(t('Mon profil')) ?></h1>
        <div class="actions">
            <a class="btn btn-outline btn-sm" href="/profil/modifier"><?= e(t('Modifier')) ?></a>
            <a class="btn btn-outline btn-sm" href="/profil/mot-de-passe"><?= e(t('Mot de passe')) ?></a>
            <a class="btn btn-outline btn-sm" href="/parametres"><?= e(t('Préférences')) ?></a>
        </div>
    </div>

    <dl class="details">
        <div><dt><?= e(t('Nom')) ?></dt><dd><?= e($user['nom']) ?></dd></div>
        <div><dt><?= e(t('Prénom')) ?></dt><dd><?= e($user['prenom']) ?></dd></div>
        <div><dt><?= e(t('Email')) ?></dt><dd><?= e($user['email']) ?></dd></div>
        <div><dt><?= e(t('Rôle')) ?></dt><dd><span class="badge"><?= e(t(role_label($user['role']))) ?></span></dd></div>
        <div><dt><?= e(t('Compte')) ?></dt><dd><span class="status status-<?= e($user['statut']) ?>"><?= e(t(ucfirst($user['statut']))) ?></span></dd></div>
        <div><dt><?= e(t('Langue')) ?></dt><dd><?= e(\App\Core\I18n::LOCALES[locale()]) ?></dd></div>
        <div><dt><?= e(t('Membre depuis le')) ?></dt><dd><?= e(fmt_date($user['created_at'])) ?></dd></div>
    </dl>
    <p class="muted"><?= e(t('Votre rôle est attribué par un administrateur : il ne peut pas être modifié ici.')) ?></p>
</div>

<div class="stats">
    <div class="stat">
        <div class="value"><?= (int) $stats['nb'] ?></div>
        <div class="label"><?= e(t('Commandes enregistrées par vous')) ?></div>
    </div>
    <div class="stat">
        <div class="value"><?= e(ariary($stats['ventes'])) ?></div>
        <div class="label"><?= e(t('Ventes terminées (hors commandes annulées)')) ?></div>
    </div>
    <div class="stat">
        <div class="value"><?= e(fmt_date($stats['derniere'], true)) ?></div>
        <div class="label"><?= e(t('Dernière commande saisie')) ?></div>
    </div>
</div>

<div class="card">
    <h2><?= e(t('Vos accès')) ?></h2>
    <ul>
        <?php foreach (menu_items() as $item): ?>
            <li><a href="<?= e($item['url']) ?>"><?= e($item['icon'] . ' ' . t($item['label'])) ?></a></li>
        <?php endforeach; ?>
    </ul>
</div>
