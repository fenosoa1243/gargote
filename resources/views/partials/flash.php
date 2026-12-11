<?php
/**
 * Messages de retour (succès, erreur, avertissement, information).
 * Erreurs et avertissements : role="alert" (annoncés tout de suite) et jamais masqués automatiquement.
 * Succès et informations : role="status", masqués après quelques secondes, fermables à tout moment.
 */
$kinds = [
    'error'   => [t('Erreur'), '✖', true],
    'warning' => [t('Attention'), '⚠', true],
    'success' => [t('Succès'), '✔', false],
    'info'    => [t('Information'), 'ℹ', false],
];
?>
<div class="flash-region">
<?php foreach ($kinds as $type => [$label, $icon, $urgent]): ?>
    <?php foreach ((array) ($flash[$type] ?? []) as $message): ?>
        <div class="alert alert-<?= $type ?>" role="<?= $urgent ? 'alert' : 'status' ?>" data-alert<?= $urgent ? '' : ' data-autohide' ?>>
            <span class="alert-icon" aria-hidden="true"><?= $icon ?></span>
            <span class="alert-text"><span class="sr-only"><?= e($label) ?> : </span><?= e((string) $message) ?></span>
            <button type="button" class="alert-close" data-alert-close aria-label="<?= e(t('Fermer ce message')) ?>">×</button>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>
</div>
