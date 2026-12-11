<?php
$kpi  = $kpi;
$var  = $variation;
$chip = function (?int $v, bool $hasBase): string {
    if (!$hasBase) { return ''; }
    if ($v === null) { return '<span class="delta">' . e(t('pas de base de comparaison')) . '</span>'; }
    $cls = $v > 0 ? 'delta up' : ($v < 0 ? 'delta down' : 'delta');
    $sym = $v > 0 ? '▲ +' : ($v < 0 ? '▼ −' : '= ');
    return '<span class="' . $cls . '">' . $sym . abs($v) . ' % ' . e(t('vs période précédente')) . '</span>';
};
$hbar = fn (float $pct, string $cls = 'bar-fill'): string =>
    '<svg class="hbar" viewBox="0 0 100 6" preserveAspectRatio="none" role="presentation" aria-hidden="true">'
    . '<rect class="hbar-bg" x="0" y="0" width="100" height="6" rx="3"/>'
    . '<rect class="' . e($cls) . '" x="0" y="0" width="' . round(max(0, min(100, $pct)), 1) . '" height="6" rx="3"/></svg>';

$statusTotal = max(1, array_sum(array_column($status, 'n')));
$late        = $alerts['late'];
$low         = $alerts['low_stock'];
$alertsCount = ($late['count'] > 0 ? 1 : 0) + ($low['count'] > 0 ? 1 : 0) + ($alerts['unavailable'] > 0 ? 1 : 0) + ($alerts['empty_categories'] > 0 ? 1 : 0);
$hasSales    = array_sum(array_column($series, 'ca')) > 0;
$granLabel   = ['hour' => t('par heure'), 'day' => t('par jour'), 'month' => t('par mois')][$period['granularity']] ?? '';
if ($period['key'] === 'tout') { $granLabel .= ', ' . t('24 derniers mois'); }
$since = static function (string $createdUtc): string {   // « depuis 5 h » puis « depuis 3 j » au-delà de 48 h
    $h = max(0, (int) floor((time() - strtotime($createdUtc . ' UTC')) / 3600));
    return $h >= 48 ? t('depuis {n} j', ['n' => intdiv($h, 24)]) : t('depuis {h} h', ['h' => $h]);
};
?>
<div class="card">
    <div class="page-head">
        <h1><?= e(t('Tableau de bord')) ?></h1>
    </div>
    <p class="muted">
        <?= e(t('Période')) ?> : <strong><?= e(t($period['label'])) ?></strong>.
        <?= e(t("Le chiffre d'affaires ne compte que les commandes terminées ; les commandes annulées ne sont jamais des ventes.")) ?>
    </p>
    <nav class="toolbar" aria-label="<?= e(t('Période')) ?>">
        <?php foreach ($periods as $k => $label): ?>
            <a class="btn btn-sm <?= $k === $period['key'] ? 'btn-primary' : 'btn-outline' ?>" href="/dashboard?periode=<?= e($k) ?>"
               <?= $k === $period['key'] ? 'aria-current="true"' : '' ?>><?= e(t($label)) ?></a>
        <?php endforeach; ?>
    </nav>
</div>

<div class="stats">
    <div class="stat">
        <div class="label"><?= e(t("Chiffre d'affaires")) ?></div>
        <div class="value"><?= e(ariary($kpi['ca'])) ?></div>
        <?= $chip($var['ca'] ?? null, $var !== null) ?>
    </div>
    <div class="stat">
        <div class="label"><?= e(t('Commandes enregistrées')) ?></div>
        <div class="value"><?= (int) $kpi['nb'] ?></div>
        <?= $chip($var['nb'] ?? null, $var !== null) ?>
    </div>
    <div class="stat">
        <div class="label"><?= e(t('Panier moyen')) ?></div>
        <div class="value"><?= e(ariary($kpi['avg_basket'])) ?></div>
        <span class="delta"><?= e(t('{n} vente(s) réalisée(s)', ['n' => (int) $kpi['nb_done']])) ?></span>
    </div>
    <div class="stat stat-open">
        <div class="label"><?= e(t('En cours')) ?></div>
        <div class="value"><?= (int) $kpi['nb_open'] ?></div>
        <span class="delta"><?= e(t('{montant} à encaisser', ['montant' => ariary($kpi['open_amount'])])) ?></span>
    </div>
    <div class="stat stat-canceled">
        <div class="label"><?= e(t('Annulées')) ?></div>
        <div class="value"><?= (int) $kpi['nb_canceled'] ?></div>
        <span class="delta"><?= e(t("{montant} hors chiffre d'affaires", ['montant' => ariary($kpi['canceled_amount'])])) ?></span>
    </div>
    <div class="stat">
        <div class="label"><?= e(t('Nouveaux clients')) ?></div>
        <div class="value"><?= (int) $kpi['new_customers'] ?></div>
        <span class="delta"><?= e(t('{n} clients au total', ['n' => (int) $totals['customers']])) ?></span>
    </div>
</div>

<?php if ($alertsCount > 0): ?>
<div class="card alerts-card">
    <h2><?= e(t('À traiter')) ?></h2>
    <ul class="alert-list">
        <?php if ($late['count'] > 0): ?>
            <li>⏳ <a href="/commandes"><?= e(t('{n} commande(s) en retard (ouvertes depuis plus de {h} h)', ['n' => (int) $late['count'], 'h' => (int) $alerts['late_hours']])) ?></a>
                <ul class="alert-detail">
                    <?php foreach ($late['rows'] as $o): ?>
                        <li><a href="/commandes/<?= (int) $o['id'] ?>">#<?= (int) $o['id'] ?></a>
                            · <?= e(full_name($o['client_prenom'], $o['client_nom']) ?: t('Client de passage')) ?>
                            · <?= e(t(\App\Models\Order::STATUTS[$o['statut']] ?? $o['statut'])) ?>
                            · <?= e($since($o['created_at'])) ?></li>
                    <?php endforeach; ?>
                    <?php if ($late['count'] > count($late['rows'])): ?>
                        <li class="muted">… <?= e(t('et {n} autre(s)', ['n' => $late['count'] - count($late['rows'])])) ?></li>
                    <?php endif; ?>
                </ul>
            </li>
        <?php endif; ?>
        <?php if ($low['count'] > 0): ?>
            <li>📉 <a href="/produits?stock=bas"><?= e(t('{n} produit(s) en stock bas ou en rupture', ['n' => (int) $low['count']])) ?></a>
                <ul class="alert-detail">
                    <?php foreach ($low['rows'] as $p): ?>
                        <li><a href="/produits/<?= (int) $p['id'] ?>"><?= e($p['nom']) ?></a> :
                            <?php if ((int) $p['stock'] === 0): ?>
                                <span class="stock-out"><?= e(t('rupture de stock')) ?></span>
                            <?php else: ?>
                                <span class="stock-low"><?= e(t('reste {n}', ['n' => (int) $p['stock']])) ?></span>
                                <span class="muted small">(<?= e(t('seuil {n}', ['n' => (int) $p['seuil_alerte']])) ?>)</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                    <?php if ($low['count'] > count($low['rows'])): ?>
                        <li class="muted">… <?= e(t('et {n} autre(s)', ['n' => $low['count'] - count($low['rows'])])) ?></li>
                    <?php endif; ?>
                </ul>
            </li>
        <?php endif; ?>
        <?php if ($alerts['unavailable'] > 0): ?>
            <li>🚫 <a href="/produits"><?= e(t('{n} produit(s) indisponible(s)', ['n' => (int) $alerts['unavailable']])) ?></a> : <?= e(t('non commandables')) ?></li>
        <?php endif; ?>
        <?php if ($alerts['empty_categories'] > 0): ?>
            <li>📂 <a href="/categories"><?= e(t('{n} catégorie(s) sans produit', ['n' => (int) $alerts['empty_categories']])) ?></a></li>
        <?php endif; ?>
    </ul>
</div>
<?php endif; ?>

<div class="card">
    <h2><?= e(t("Chiffre d'affaires")) ?> <span class="muted small">(<?= e($granLabel) ?>)</span></h2>
    <?php if (!$hasSales): ?>
        <p class="muted"><?= e(t('Aucune vente réalisée (commande terminée) sur cette période.')) ?></p>
    <?php else:
        $n = count($series);
        $w = 720; $h = 240; $padL = 8; $padB = 28; $padT = 22;
        $max  = max(1, max(array_column($series, 'ca')));
        $slot = ($w - $padL * 2) / $n;
        $bw   = max(2, $slot * 0.7);
        $step = (int) ceil($n / 12);
        ?>
        <svg class="chart" viewBox="0 0 <?= $w ?> <?= $h ?>" role="img"
             aria-label="<?= e(t("Chiffre d'affaires")) ?>, <?= e(mb_strtolower(t($period['label']))) ?>, max <?= e(ariary($max)) ?>">
            <text class="axis" x="<?= $padL ?>" y="12">max : <?= e(ariary($max)) ?></text>
            <line class="axis-line" x1="<?= $padL ?>" y1="<?= $h - $padB ?>" x2="<?= $w - $padL ?>" y2="<?= $h - $padB ?>"/>
            <?php foreach ($series as $i => $pt):
                $bh = $pt['ca'] > 0 ? max(2, ($pt['ca'] / $max) * ($h - $padB - $padT)) : 0;
                $x  = $padL + $i * $slot + ($slot - $bw) / 2;
                ?>
                <g>
                    <title><?= e($pt['label'] . ' : ' . ariary($pt['ca']) . ' (' . t('{n} vente(s)', ['n' => $pt['nb']]) . ')') ?></title>
                    <rect class="bar-fill" x="<?= round($x, 1) ?>" y="<?= round($h - $padB - $bh, 1) ?>" width="<?= round($bw, 1) ?>" height="<?= round($bh, 1) ?>" rx="2"/>
                </g>
                <?php if ($i % $step === 0): ?>
                    <text class="axis" text-anchor="middle" x="<?= round($padL + $i * $slot + $slot / 2, 1) ?>" y="<?= $h - 9 ?>"><?= e($pt['label']) ?></text>
                <?php endif; ?>
            <?php endforeach; ?>
        </svg>
    <?php endif; ?>
</div>

<div class="dash-grid">
    <div class="card">
        <h2><?= e(t('Commandes par statut')) ?></h2>
        <?php if (array_sum(array_column($status, 'n')) === 0): ?>
            <p class="muted"><?= e(t('Aucune commande sur cette période.')) ?></p>
        <?php else: ?>
            <ul class="bars">
                <?php foreach ($status as $s): ?>
                    <li>
                        <div class="bars-head"><span class="status status-<?= e($s['code']) ?>"><?= e(t($s['label'])) ?></span>
                            <strong><?= (int) $s['n'] ?></strong></div>
                        <?= $hbar($s['n'] / $statusTotal * 100, 'fill-' . $s['code']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2><?= e(t('Ventes par catégorie')) ?></h2>
        <?php if (!$categories): ?>
            <p class="muted"><?= e(t('Aucune vente réalisée sur cette période.')) ?></p>
        <?php else: $catTotal = max(1, array_sum(array_column($categories, 'revenue'))); ?>
            <ul class="bars">
                <?php foreach ($categories as $c): ?>
                    <li>
                        <div class="bars-head"><span><?= e($c['nom']) ?></span>
                            <strong><?= e(ariary($c['revenue'])) ?> <span class="muted small">(<?= round($c['revenue'] / $catTotal * 100) ?> %)</span></strong></div>
                        <?= $hbar($c['revenue'] / $catTotal * 100) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="dash-grid">
    <div class="card">
        <h2><?= e(t('Produits les plus vendus')) ?></h2>
        <?php if (!$topProducts): ?>
            <p class="muted"><?= e(t('Aucune vente réalisée sur cette période.')) ?></p>
        <?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th scope="col"><?= e(t('Produit')) ?></th><th scope="col" class="num"><?= e(t('Qté')) ?></th><th scope="col" class="num"><?= e(t("Chiffre d'affaires")) ?></th></tr></thead>
                <tbody>
                <?php foreach ($topProducts as $p): ?>
                    <tr>
                        <td><?= $p['deleted_at'] === null ? '<a href="/produits/' . (int) $p['id'] . '">' . e($p['nom']) . '</a>' : e($p['nom']) . ' <span class="muted small">(' . e(t('supprimé')) . ')</span>' ?></td>
                        <td class="num"><?= (int) $p['qty'] ?></td>
                        <td class="num"><?= e(ariary($p['revenue'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2><?= e(t('Meilleurs clients')) ?></h2>
        <?php if (!$topCustomers): ?>
            <p class="muted"><?= e(t('Aucune vente réalisée sur cette période.')) ?></p>
        <?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th scope="col"><?= e(t('Client')) ?></th><th scope="col" class="num"><?= e(t('Commandes')) ?></th><th scope="col" class="num"><?= e(t('Total')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($topCustomers as $c): $name = full_name($c['prenom'], $c['nom']); ?>
                    <tr>
                        <td><?= $c['deleted_at'] === null ? '<a href="/clients/' . (int) $c['id'] . '">' . e($name) . '</a>' : e($name) . ' <span class="muted small">(' . e(t('supprimé')) . ')</span>' ?></td>
                        <td class="num"><?= (int) $c['nb'] ?></td>
                        <td class="num"><?= e(ariary($c['revenue'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="page-head">
        <h2><?= e(t('Dernières commandes')) ?></h2>
        <div class="actions"><a class="btn btn-outline btn-sm" href="/commandes"><?= e(t('Toutes les commandes')) ?></a></div>
    </div>
    <?php if (!$recent): ?>
        <p class="muted"><?= e(t('Aucune commande enregistrée.')) ?></p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th scope="col"><?= e(t('N°')) ?></th><th scope="col"><?= e(t('Client')) ?></th><th scope="col"><?= e(t('Date')) ?></th><th scope="col"><?= e(t('Statut')) ?></th><th scope="col" class="num"><?= e(t('Total')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($recent as $o): ?>
                <tr>
                    <td><a href="/commandes/<?= (int) $o['id'] ?>">#<?= (int) $o['id'] ?></a></td>
                    <td><?= e(full_name($o['client_prenom'], $o['client_nom']) ?: t('Client de passage')) ?></td>
                    <td><?= e(fmt_date($o['created_at'], true)) ?></td>
                    <td><span class="status status-<?= e($o['statut']) ?>"><?= e(t(\App\Models\Order::STATUTS[$o['statut']] ?? $o['statut'])) ?></span></td>
                    <td class="num"><?= e(ariary($o['total'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
