<?php

// Un fichier par fonctionnalité
foreach (['public', 'account', 'dashboard', 'modules', 'trash', 'admin', 'legacy'] as $file) {
    require BASE_PATH . "/routes/$file.php";
}