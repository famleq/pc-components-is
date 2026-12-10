PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS build_items;
DROP TABLE IF EXISTS builds;
DROP TABLE IF EXISTS components;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
                       id INTEGER PRIMARY KEY AUTOINCREMENT,
                       full_name TEXT NOT NULL,
                       email TEXT NOT NULL UNIQUE,
                       password_hash TEXT NOT NULL,
                       role TEXT NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'manager')),
                       created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE categories (
                            id INTEGER PRIMARY KEY AUTOINCREMENT,
                            slug TEXT NOT NULL UNIQUE,
                            name TEXT NOT NULL,
                            sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE components (
                            id INTEGER PRIMARY KEY AUTOINCREMENT,
                            category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
                            sku TEXT NOT NULL UNIQUE,
                            brand TEXT NOT NULL,
                            model TEXT NOT NULL,
                            price REAL NOT NULL CHECK (price >= 0),
                            stock_qty INTEGER NOT NULL DEFAULT 0 CHECK (stock_qty >= 0),
                            socket TEXT NULL,
                            ram_type TEXT NULL,
                            form_factor TEXT NULL,
                            tdp_watts INTEGER NOT NULL DEFAULT 0 CHECK (tdp_watts >= 0),
                            psu_wattage INTEGER NULL CHECK (psu_wattage IS NULL OR psu_wattage > 0),
                            length_mm INTEGER NULL CHECK (length_mm IS NULL OR length_mm > 0),
                            height_mm INTEGER NULL CHECK (height_mm IS NULL OR height_mm > 0),
                            capacity_gb INTEGER NULL CHECK (capacity_gb IS NULL OR capacity_gb > 0),
                            description TEXT NULL,
                            created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE builds (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
                        title TEXT NOT NULL,
                        total_price REAL NOT NULL DEFAULT 0 CHECK (total_price >= 0),
                        estimated_wattage INTEGER NOT NULL DEFAULT 0 CHECK (estimated_wattage >= 0),
                        is_compatible INTEGER NOT NULL DEFAULT 1 CHECK (is_compatible IN (0, 1)),
                        created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE build_items (
                             id INTEGER PRIMARY KEY AUTOINCREMENT,
                             build_id INTEGER NOT NULL REFERENCES builds(id) ON DELETE CASCADE,
                             component_id INTEGER NOT NULL REFERENCES components(id) ON DELETE RESTRICT,
                             quantity INTEGER NOT NULL DEFAULT 1 CHECK (quantity > 0),
                             UNIQUE (build_id, component_id)
);

CREATE TABLE orders (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
                        customer_name TEXT NOT NULL,
                        customer_phone TEXT NOT NULL,
                        customer_email TEXT NOT NULL,
                        delivery_address TEXT NOT NULL,
                        status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'confirmed', 'shipped', 'cancelled')),
                        total_amount REAL NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
                        created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE order_items (
                             id INTEGER PRIMARY KEY AUTOINCREMENT,
                             order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
                             component_id INTEGER NOT NULL REFERENCES components(id) ON DELETE RESTRICT,
                             quantity INTEGER NOT NULL CHECK (quantity > 0),
                             unit_price REAL NOT NULL CHECK (unit_price >= 0)
);

CREATE INDEX idx_components_category ON components(category_id);
CREATE INDEX idx_components_socket ON components(socket);
CREATE INDEX idx_components_ram_type ON components(ram_type);
CREATE INDEX idx_build_items_build ON build_items(build_id);
CREATE INDEX idx_order_items_order ON order_items(order_id);