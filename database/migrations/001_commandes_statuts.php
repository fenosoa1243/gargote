<?php

// Remplace servie/payee par prete/terminee. Sans effet si c'est déjà fait.
return function (PDO $db): void {
    $sql = (string) $db->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'orders'")->fetchColumn();
    if ($sql === '' || str_contains($sql, "'terminee'")) {
        return;
    }

    $db->exec('PRAGMA foreign_keys = OFF');   // sans effet dans une transaction : à faire avant
    $db->beginTransaction();
    try {
        $db->exec("CREATE TABLE orders_new (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER REFERENCES customers(id) ON DELETE SET NULL,
            user_id     INTEGER NOT NULL REFERENCES users(id),
            statut      TEXT NOT NULL DEFAULT 'en_attente'
                        CHECK (statut IN ('en_attente', 'en_preparation', 'prete', 'terminee', 'annulee')),
            total       INTEGER NOT NULL DEFAULT 0,
            created_at  TEXT NOT NULL DEFAULT (datetime('now')),
            updated_at  TEXT NOT NULL DEFAULT (datetime('now')),
            deleted_at  TEXT
        )");
        $db->exec("INSERT INTO orders_new (id, customer_id, user_id, statut, total, created_at, updated_at, deleted_at)
            SELECT id, customer_id, user_id,
                   CASE statut WHEN 'servie' THEN 'prete' WHEN 'payee' THEN 'terminee' ELSE statut END,
                   total, created_at, updated_at, deleted_at
            FROM orders");
        $db->exec('DROP TABLE orders');
        $db->exec('ALTER TABLE orders_new RENAME TO orders');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_orders_created  ON orders (created_at)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_orders_statut   ON orders (statut)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_orders_customer ON orders (customer_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_orders_user     ON orders (user_id)');
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        $db->exec('PRAGMA foreign_keys = ON');
        throw $e;
    }

    $broken = $db->query('PRAGMA foreign_key_check')->fetchAll();
    $db->exec('PRAGMA foreign_keys = ON');
    if ($broken) {
        throw new RuntimeException('Migration des statuts : clés étrangères invalides après reconstruction.');
    }
};