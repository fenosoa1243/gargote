<div class="card">
    <h1>Utilisateurs</h1>
    <p class="muted">Comptes de l'application et rôles attribués.</p>

    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Nom</th>
                <th>Email</th>
                <th>Rôle</th>
                <th>Statut</th>
                <?php if (can('roles.manage')): ?><th>Modifier le rôle</th><?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['prenom'] . ' ' . $u['nom']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge"><?= e(role_label($u['role'])) ?></span></td>
                    <td><?= e($u['statut']) ?></td>
                    <?php if (can('roles.manage')): ?>
                        <td>
                            <?php if ((int) $u['id'] === (int) $user['id']): ?>
                                <span class="muted">Votre compte</span>
                            <?php else: ?>
                                <form method="post" action="/admin/users/<?= (int) $u['id'] ?>/role" class="inline-form">
                                    <?= csrf_field() ?>
                                    <select name="role" aria-label="Rôle">
                                        <?php foreach ($roles as $r): ?>
                                            <option value="<?= e($r) ?>" <?= $r === $u['role'] ? 'selected' : '' ?>>
                                                <?= e(role_label($r)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Enregistrer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>