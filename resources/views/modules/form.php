<div class="card">
    <div class="page-head"><h1><?= e($heading) ?></h1></div>
    <?php if (field_error('global')): ?><div class="alert alert-error"><?= e(field_error('global')) ?></div><?php endif; ?>
    <form method="post" action="<?= e($formAction) ?>" class="form-grid">
        <?= csrf_field() ?>
        <?php $v = fn(string $key, string $default = '') => e(old($key, (string)($record[$key] ?? $default))); ?>
        <?php if ($module['key'] === 'clients'): ?>
            <div class="field"><label for="nom">Nom *</label><input id="nom" name="nom" required maxlength="100" value="<?= $v('nom') ?>"><?php if(field_error('nom')): ?><p class="field-error"><?= e(field_error('nom')) ?></p><?php endif; ?></div>
            <div class="field"><label for="prenom">Prénom</label><input id="prenom" name="prenom" maxlength="100" value="<?= $v('prenom') ?>"></div>
            <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" maxlength="30" value="<?= $v('telephone') ?>"></div>
            <div class="field"><label for="adresse">Adresse</label><textarea id="adresse" name="adresse" rows="3"><?= $v('adresse') ?></textarea></div>
        <?php elseif ($module['key'] === 'categories'): ?>
            <div class="field"><label for="nom">Nom *</label><input id="nom" name="nom" required maxlength="100" value="<?= $v('nom') ?>"><?php if(field_error('nom')): ?><p class="field-error"><?= e(field_error('nom')) ?></p><?php endif; ?></div>
            <div class="field"><label for="description">Description</label><textarea id="description" name="description" rows="4"><?= $v('description') ?></textarea></div>
        <?php elseif ($module['key'] === 'produits'): ?>
            <div class="field"><label for="nom">Nom du produit *</label><input id="nom" name="nom" required maxlength="120" value="<?= $v('nom') ?>"><?php if(field_error('nom')): ?><p class="field-error"><?= e(field_error('nom')) ?></p><?php endif; ?></div>
            <div class="field"><label for="category_id">Catégorie *</label><select id="category_id" name="category_id" required><option value="">Choisir…</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $v('category_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?></select><?php if(field_error('category_id')): ?><p class="field-error"><?= e(field_error('category_id')) ?></p><?php endif; ?></div>
            <div class="field"><label for="type">Type</label><select id="type" name="type"><option value="plat" <?= $v('type','plat') === 'plat' ? 'selected' : '' ?>>Plat</option><option value="boisson" <?= $v('type') === 'boisson' ? 'selected' : '' ?>>Boisson</option></select></div>
            <div class="field"><label for="prix">Prix (Ar) *</label><input type="number" id="prix" name="prix" min="0" step="1" required value="<?= $v('prix') ?>"><?php if(field_error('prix')): ?><p class="field-error"><?= e(field_error('prix')) ?></p><?php endif; ?></div>
            <div class="field"><label for="disponible">Disponibilité</label><select id="disponible" name="disponible"><option value="1" <?= $v('disponible','1') === '1' ? 'selected' : '' ?>>Disponible</option><option value="0" <?= $v('disponible') === '0' ? 'selected' : '' ?>>Indisponible</option></select></div>
        <?php elseif ($module['key'] === 'commandes'): ?>
            <div class="field"><label for="customer_id">Client</label><select id="customer_id" name="customer_id"><option value="0">Client de passage</option><?php foreach($customers as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $v('customer_id','0') == $c['id'] ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?></select><?php if(field_error('customer_id')): ?><p class="field-error"><?= e(field_error('customer_id')) ?></p><?php endif; ?></div>
            <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach($statuses as $key=>$label): ?><option value="<?= e($key) ?>" <?= $v('statut','en_attente') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><?php if(field_error('statut')): ?><p class="field-error"><?= e(field_error('statut')) ?></p><?php endif; ?></div>
            <div class="field"><label for="product_id">Produit *</label><select id="product_id" name="product_id" required><option value="">Choisir…</option><?php foreach($products as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $v('product_id') == $p['id'] ? 'selected' : '' ?>><?= e($p['label']) ?></option><?php endforeach; ?></select><?php if(field_error('product_id')): ?><p class="field-error"><?= e(field_error('product_id')) ?></p><?php endif; ?></div>
            <div class="field"><label for="quantite">Quantité *</label><input type="number" id="quantite" name="quantite" min="1" step="1" required value="<?= $v('quantite','1') ?>"><?php if(field_error('quantite')): ?><p class="field-error"><?= e(field_error('quantite')) ?></p><?php endif; ?></div>
            <p class="muted">Cette version du formulaire gère une ligne de produit par commande. Le prix est repris automatiquement depuis le catalogue.</p>
        <?php endif; ?>
        <div class="actions"><button type="submit" class="btn btn-primary"><?= isset($record['id']) ? 'Enregistrer les modifications' : 'Créer' ?></button><a class="btn btn-outline" href="<?= e($backUrl) ?>">Annuler</a></div>
    </form>
</div>
