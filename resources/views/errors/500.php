<h1>Une erreur est survenue</h1>
<p class="muted">Veuillez réessayer plus tard.</p>
<?php if (!empty($details)): ?>
    <pre class="debug"><?= e($details) ?></pre>
<?php endif; ?>
<a class="btn btn-primary btn-block" href="/">Retour à l'accueil</a>