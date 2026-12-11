<?php

// Un fichier par fonctionnalité
foreach (['public', 'account', 'dashboard', 'modules', 'trash', 'notifications', 'admin', 'legacy'] as $file) {
    require BASE_PATH . "/routes/$file.php";
}