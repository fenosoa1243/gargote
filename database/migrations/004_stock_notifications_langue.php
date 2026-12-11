<?php

// Stock des produits, langue et notifications des utilisateurs (sans perte de données ; relançable).
return function (PDO $db): void {
    $cols = fn (string $table): array => array_column($db->query("PRAGMA table_info($table)")->fetchAll(), 'name');

    // --- Produits : stock suivi (NULL = non suivi) et seuil d'alerte
    $p = $cols('products');
    if (!in_array('stock', $p, true)) {
        $db->exec('ALTER TABLE products ADD COLUMN stock INTEGER CHECK (stock IS NULL OR stock >= 0)');
    }
    if (!in_array('seuil_alerte', $p, true)) {
        $db->exec('ALTER TABLE products ADD COLUMN seuil_alerte INTEGER NOT NULL DEFAULT 5 CHECK (seuil_alerte >= 0)');
    }

    // --- Lignes de commande : 1 = le stock a été décompté pour cette ligne (donc à rendre en cas d'annulation)
    if (!in_array('stock_applied', $cols('order_lines'), true)) {
        $db->exec('ALTER TABLE order_lines ADD COLUMN stock_applied INTEGER NOT NULL DEFAULT 0 CHECK (stock_applied IN (0, 1))');
    }

    // --- Utilisateurs : langue et notifications
    $u = $cols('users');
    if (!in_array('pref_langue', $u, true)) {
        $db->exec("ALTER TABLE users ADD COLUMN pref_langue TEXT CHECK (pref_langue IS NULL OR pref_langue IN ('fr', 'en'))");
    }
    if (!in_array('notif_commandes', $u, true)) {
        $db->exec('ALTER TABLE users ADD COLUMN notif_commandes INTEGER NOT NULL DEFAULT 1 CHECK (notif_commandes IN (0, 1))');
    }
    if (!in_array('notif_stock', $u, true)) {
        $db->exec('ALTER TABLE users ADD COLUMN notif_stock INTEGER NOT NULL DEFAULT 1 CHECK (notif_stock IN (0, 1))');
    }

    // --- Notifications internes
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id    INTEGER NOT NULL,
        type       TEXT NOT NULL CHECK (type IN ('order_status', 'low_stock')),
        data       TEXT NOT NULL DEFAULT '{}',
        url        TEXT,
        ref        TEXT,
        created_at TEXT NOT NULL DEFAULT (datetime('now')),
        read_at    TEXT,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    $db->exec('CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications (user_id, read_at, created_at)');
};
