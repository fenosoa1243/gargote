<div class="card">
    <div class="page-head">
        <h1>Mon profil</h1>
        <div class="actions">
            <a class="btn btn-outline btn-sm" href="/profil/modifier">Modifier</a>
            <a class="btn btn-outline btn-sm" href="/profil/mot-de-passe">Mot de passe</a>
            <a class="btn btn-outline btn-sm" href="/parametres">Préférences</a>
        </div>
    </div>

    <dl class="details">
        <div><dt>Nom</dt><dd><?= e($user['nom']) ?></dd></div>
        <div><dt>Prénom</dt><dd><?= e($user['prenom']) ?></dd></div>
        <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
        <div><dt>Rôle</dt><dd><span class="badge"><?= e(role_label($user['role'])) ?></span></dd></div>
        <div><dt>Compte</dt><dd><span class="status status-<?= e($user['statut']) ?>"><?= e(ucfirst($user['statut'])) ?></span></dd></div>
        <div><dt>Membre depuis le</dt><dd><?= e(fmt_date($user['created_at'])) ?></dd></div>
    </dl>
    <p class="muted">Votre rôle est attribué par un administrateur : il ne peut pas être modifié ici.</p>
</div>

<div class="stats">
    <div class="stat">
        <div class="value"><?= (int) $stats['nb'] ?></div>
        <div class="label">Commande<?= $stats['nb'] > 1 ? 's' : '' ?> enregistrée<?= $stats['nb'] > 1 ? 's' : '' ?> par vous</div>
    </div>
    <div class="stat">
        <div class="value"><?= e(ariary($stats['ventes'])) ?></div>
        <div class="label">Ventes terminées (hors commandes annulées)</div>
    </div>
    <div class="stat">
        <div class="value"><?= e(fmt_date($stats['derniere'], true)) ?></div>
        <div class="label">Dernière commande saisie</div>
    </div>
</div>

<div class="card">
    <h2>Vos accès</h2>
    <ul>
        <?php foreach (menu_items() as $item): ?>
            <li><a href="<?= e($item['url']) ?>"><?= e($item['icon'] . ' ' . $item['label']) ?></a></li>
        <?php endforeach; ?>
    </ul>
</div>
