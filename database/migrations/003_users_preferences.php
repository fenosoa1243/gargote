<?php

// Préférences personnelles de l'utilisateur (étape 9). Sans effet si déjà appliquée.
return function (PDO $db): void {
    $columns = array_column($db->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    if (!in_array('pref_per_page', $columns, true)) {
        $db->exec('ALTER TABLE users ADD COLUMN pref_per_page INTEGER CHECK (pref_per_page IS NULL OR pref_per_page IN (10, 25, 50, 100))');
    }
    if (!in_array('pref_periode', $columns, true)) {
        $db->exec("ALTER TABLE users ADD COLUMN pref_periode TEXT CHECK (pref_periode IS NULL OR pref_periode IN ('today', '7j', '30j', 'mois', 'annee', 'tout'))");
    }
};
