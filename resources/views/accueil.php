<div class="card">
    <h1>Bonjour <?= e($user['prenom']) ?> 👋</h1>
    <p class="muted">
        Vous êtes connecté en tant que <strong><?= e(role_label($user['role'])) ?></strong>.
        Voici les modules auxquels vous avez accès :
    </p>
</div>

<div class="grid">
    <?php foreach (menu_items() as $item): ?>
        <?php if ($item['url'] === '/accueil') continue; ?>
        <a class="module-card" href="<?= e($item['url']) ?>">
            <span class="icon"><?= e($item['icon']) ?></span>
            <strong><?= e($item['label']) ?></strong>
        </a>
    <?php endforeach; ?>
</div>