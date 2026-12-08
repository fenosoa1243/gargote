<div class="card list-card">
    <div class="page-head">
        <h1>Corbeille</h1>
    </div>
    <p class="muted">Les éléments supprimés ne sont pas effacés : ils sont conservés avec leur historique et peuvent être restaurés.</p>

    <div class="toolbar">
        <?php foreach ($types as $key => $t): ?>
            <a class="btn btn-sm <?= $key === $type ? 'btn-primary' : 'btn-outline' ?>" href="/corbeille?type=<?= e($key) ?>">
                <?= e($t['label']) ?> (<?= (int) $counts[$key] ?>)
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (!$rows): ?>
        <p class="muted">Aucun élément supprimé dans « <?= e($types[$type]['label']) ?> ».</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col"><?= e($types[$type]['singular']) ?></th>
                    <th scope="col">Détail</th>
                    <th scope="col">Supprimé le</th>
                    <th scope="col" class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= (int) $r['id'] ?></td>
                        <td><?= e((string) $r['label']) ?></td>
                        <td><?= e((string) ($r['info'] ?? '') ?: '—') ?></td>
                        <td><?= e(fmt_date($r['deleted_at'], true)) ?></td>
                        <td class="col-actions">
                            <form method="post" action="/corbeille/<?= e($type) ?>/<?= (int) $r['id'] ?>/restaurer" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-sm">Restaurer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($rows) >= 200): ?>
            <p class="muted">Les 200 suppressions les plus récentes sont affichées.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
