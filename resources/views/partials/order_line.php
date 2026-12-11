<?php
$pidErr = field_error("lines.$i.product_id");
$qtyErr = field_error("lines.$i.quantite");
?>
<tr class="line" data-line>
    <td>
        <select name="lines[<?= e((string) $i) ?>][product_id]" class="line-product" aria-label="Produit"<?= $pidErr ? ' aria-invalid="true"' : '' ?>>
            <option value="">— Choisir un produit —</option>
            <?php foreach ($groups as $cat => $items): ?>
                <optgroup label="<?= e((string) $cat) ?>">
                    <?php foreach ($items as $p): ?>
                        <?php $unavailable = (int) $p['disponible'] !== 1; ?>
                        <?php if ($unavailable && !in_array((int) $p['id'], $keepIds, true)) { continue; } ?>
                        <option value="<?= (int) $p['id'] ?>" data-price="<?= (int) $p['prix'] ?>"<?= (string) $p['id'] === (string) $pid ? ' selected' : '' ?>>
                            <?= e($p['nom'] . ' — ' . ariary($p['prix']) . ($unavailable ? ' (indisponible)' : '')
                                . ($p['stock'] !== null ? ' · stock : ' . (int) $p['stock'] : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>
        <p class="field-error" role="alert"<?= $pidErr ? '' : ' hidden' ?>><?= e((string) $pidErr) ?></p>
    </td>
    <td class="num line-price">—</td>
    <td>
        <input type="number" name="lines[<?= e((string) $i) ?>][quantite]" class="line-qty" aria-label="Quantité"
               min="1" max="99" step="1" inputmode="numeric" required value="<?= e((string) $qty) ?>"<?= $qtyErr ? ' aria-invalid="true"' : '' ?>>
        <p class="field-error" role="alert"<?= $qtyErr ? '' : ' hidden' ?>><?= e((string) $qtyErr) ?></p>
    </td>
    <td class="num line-subtotal">0 Ar</td>
    <td class="col-actions">
        <button type="button" class="btn btn-outline btn-sm" data-remove-line aria-label="Retirer cette ligne">✕</button>
    </td>
</tr>