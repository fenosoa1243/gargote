<?php
$descriptions = [
    'utilisateur'  => "Saisissez les commandes et gérez vos clients.",
    'gestionnaire' => "Pilotez l'activité : catalogue, commandes et statistiques.",
    'admin'        => "Gérez les comptes, les rôles et l'ensemble de l'application.",
];

$quick = array_filter([
    ['+ Nouvelle commande',  '/commandes/creer',  'orders.create'],
    ['+ Nouveau client',     '/clients/creer',    'customers.manage'],
    ['+ Nouveau plat',       '/produits/creer',   'products.manage'],
    ['+ Nouvelle catégorie', '/categories/creer', 'categories.manage'],
], fn (array $q) => can($q[2]));
?>
<div class="card">
    <h1>Bonjour <?= e($user['prenom']) ?> 👋</h1>
    <p class="muted">
        Vous êtes connecté en tant que <strong><?= e(role_label($user['role'])) ?></strong>.
        <?= e($descriptions[$user['role']] ?? '') ?>
    </p>

    <?php if ($quick): ?>
        <div class="actions">
            <?php foreach ($quick as [$label, $url]): ?>
                <a class="btn btn-primary btn-sm" href="<?= e($url) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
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