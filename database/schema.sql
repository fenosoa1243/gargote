PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    nom        TEXT NOT NULL,
    prenom     TEXT NOT NULL,
    email      TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password   TEXT NOT NULL,
    role       TEXT NOT NULL DEFAULT 'utilisateur'
               CHECK (role IN ('admin', 'gestionnaire', 'utilisateur')),
    statut     TEXT NOT NULL DEFAULT 'actif'
               CHECK (statut IN ('actif', 'inactif', 'suspendu')),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    pref_per_page INTEGER CHECK (pref_per_page IS NULL OR pref_per_page IN (10, 25, 50, 100)),
    pref_periode  TEXT CHECK (pref_periode IS NULL OR pref_periode IN ('today', '7j', '30j', 'mois', 'annee', 'tout')),
    pref_langue   TEXT CHECK (pref_langue IS NULL OR pref_langue IN ('fr', 'en')),
    notif_commandes INTEGER NOT NULL DEFAULT 1 CHECK (notif_commandes IN (0, 1)),
    notif_stock     INTEGER NOT NULL DEFAULT 1 CHECK (notif_stock IN (0, 1))
);

CREATE TABLE IF NOT EXISTS password_resets (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    email        TEXT NOT NULL,
    ip_address   TEXT NOT NULL,
    attempted_at TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_login_attempts_email_ip
    ON login_attempts (email, ip_address, attempted_at);
CREATE INDEX IF NOT EXISTS idx_login_attempts_ip
    ON login_attempts (ip_address, attempted_at);
    
CREATE TABLE IF NOT EXISTS customers (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    nom        TEXT NOT NULL,
    prenom     TEXT NOT NULL DEFAULT '',
    telephone  TEXT,
    adresse    TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT
);

CREATE TABLE IF NOT EXISTS categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT NOT NULL,
    description TEXT,
    created_at  TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at  TEXT
);
-- Nom unique parmi les catégories non supprimées
CREATE UNIQUE INDEX IF NOT EXISTS idx_categories_nom
    ON categories (nom COLLATE NOCASE) WHERE deleted_at IS NULL;

CREATE TABLE IF NOT EXISTS products (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT NOT NULL,
    description TEXT,
    category_id INTEGER NOT NULL REFERENCES categories(id),
    type        TEXT NOT NULL DEFAULT 'plat' CHECK (type IN ('plat', 'boisson')),
    prix        INTEGER NOT NULL CHECK (prix >= 0),
    disponible  INTEGER NOT NULL DEFAULT 1 CHECK (disponible IN (0, 1)),
    created_at  TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at  TEXT,
    stock         INTEGER CHECK (stock IS NULL OR stock >= 0),          -- NULL = stock non suivi
    seuil_alerte  INTEGER NOT NULL DEFAULT 5 CHECK (seuil_alerte >= 0)
);

CREATE TABLE IF NOT EXISTS orders (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER REFERENCES customers(id) ON DELETE SET NULL,
    user_id     INTEGER NOT NULL REFERENCES users(id),
    statut      TEXT NOT NULL DEFAULT 'en_attente'
                CHECK (statut IN ('en_attente', 'en_preparation', 'prete', 'terminee', 'annulee')),
    total       INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at  TEXT
);

CREATE TABLE IF NOT EXISTS order_lines (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id      INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id    INTEGER NOT NULL REFERENCES products(id),
    quantite      INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    stock_applied INTEGER NOT NULL DEFAULT 0 CHECK (stock_applied IN (0, 1))   -- 1 = stock décompté pour cette ligne
);

CREATE TABLE IF NOT EXISTS notifications (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL,
    type       TEXT NOT NULL CHECK (type IN ('order_status', 'low_stock')),
    data       TEXT NOT NULL DEFAULT '{}',
    url        TEXT,
    ref        TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    read_at    TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications (user_id, read_at, created_at);

CREATE INDEX IF NOT EXISTS idx_customers_nom     ON customers (nom COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_products_category ON products (category_id);
CREATE INDEX IF NOT EXISTS idx_orders_created    ON orders (created_at);
CREATE INDEX IF NOT EXISTS idx_orders_statut     ON orders (statut);
CREATE INDEX IF NOT EXISTS idx_orders_customer   ON orders (customer_id);
CREATE INDEX IF NOT EXISTS idx_orders_user       ON orders (user_id);
CREATE INDEX IF NOT EXISTS idx_lines_order       ON order_lines (order_id);
CREATE INDEX IF NOT EXISTS idx_lines_product     ON order_lines (product_id);

CREATE UNIQUE INDEX IF NOT EXISTS idx_products_nom_cat
    ON products (nom COLLATE NOCASE, category_id) WHERE deleted_at IS NULL;