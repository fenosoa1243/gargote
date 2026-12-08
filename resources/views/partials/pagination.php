<?php $page = $list['page']; $pages = $list['pages']; ?>
<div class="list-footer">
    <p class="muted">
        Affichage de <strong><?= $list['from'] ?></strong> à <strong><?= $list['to'] ?></strong>
        sur <strong><?= number_format($list['total'], 0, ',', ' ') ?></strong>
        résultat<?= $list['total'] > 1 ? 's' : '' ?>
    </p>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a href="<?= e(list_url(['page' => $page - 1])) ?>" rel="prev">‹ Précédent</a>
            <?php else: ?>
                <span class="disabled">‹ Précédent</span>
            <?php endif; ?>

            <?php foreach (page_window($page, $pages) as $p): ?>
                <?php if ($p === null): ?>
                    <span class="gap">…</span>
                <?php elseif ($p === $page): ?>
                    <span class="current" aria-current="page"><?= $p ?></span>
                <?php else: ?>
                    <a href="<?= e(list_url(['page' => $p])) ?>"><?= $p ?></a>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if ($page < $pages): ?>
                <a href="<?= e(list_url(['page' => $page + 1])) ?>" rel="next">Suivant ›</a>
            <?php else: ?>
                <span class="disabled">Suivant ›</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>