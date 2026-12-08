<?php
$roleOptions = array_combine($roles, array_map('role_label', $roles));
$statutOptions = ['actif' => 'Actif', 'inactif' => 'Inactif', 'suspendu' => 'Suspendu'];
?>
<div class="card list-card" data-list>
    <div class="page-head">
        <h1>Utilisateurs</h1>
    </div>

    <form method="get" action="/admin/utilisateurs" class="toolbar" data-list-form>
        <div class="field-inline grow">
            <label for="q">Recherche</label>
            <input type="search" id="q" name="q" value="<?= e(get_param('q')) ?>" maxlength="100"
                   placeholder="Nom, prénom ou email" autocomplete="off" data-live-search>
        </div>
        <?= filter_select('role', 'Rôle', $roleOptions, 'Tous') ?>
        <?= filter_select('statut', 'Statut', $statutOptions, 'Tous') ?>
        <?= per_page_select($list) ?>
        <?= list_hidden($list) ?>
        <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
        <?= list_reset_link() ?>
    </form>

    <?php if ($list['total'] === 0): ?>
        <?php partial('empty', [
            'list' => $list, 'emptyTitle' => 'Aucun utilisateur',
            'emptyText' => "Aucun compte n'existe.", 'createUrl' => null, 'createLabel' => '',
        ]); ?>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <?= sort_header('id', 'ID', $list) ?>
                    <?= sort_header('nom', 'Nom', $list) ?>
                    <?= sort_header('email', 'Email', $list) ?>
                    <?= sort_header('role', 'Rôle', $list) ?>
                    <?= sort_header('statut', 'Statut', $list) ?>
                    <?= sort_header('date', 'Créé le', $list) ?>
                    <th scope="col" class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($list['rows'] as $u): ?>
                    <tr>
                        <td><?= (int) $u['id'] ?></td>
                        <td><?= e($u['prenom'] . ' ' . $u['nom']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><span class="badge"><?= e(role_label($u['role'])) ?></span></td>
                        <td><span class="status status-<?= e($u['statut']) ?>"><?= e($statutOptions[$u['statut']] ?? $u['statut']) ?></span></td>
                        <td><?= e(fmt_date($u['created_at'])) ?></td>
                        <td class="col-actions">
                            <?php if (can('roles.manage')): ?>
                                <?php if ((int) $u['id'] === (int) $user['id']): ?>
                                    <span class="muted">Votre compte</span>
                                <?php else: ?>
                                    <form method="post" action="/admin/utilisateurs/<?= (int) $u['id'] ?>/role" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="return" value="<?= e(list_url()) ?>">
                                        <select name="role" aria-label="Rôle de <?= e($u['prenom']) ?>">
                                            <?php foreach ($roles as $r): ?>
                                                <option value="<?= e($r) ?>" <?= $r === $u['role'] ? 'selected' : '' ?>><?= e(role_label($r)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-sm">Enregistrer</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php partial('pagination', ['list' => $list]); ?>
    <?php endif; ?>

    <div class="list-loading" role="status" aria-live="polite"><span class="spinner"></span> Chargement…</div>
</div>