<?php
declare(strict_types=1);

return static function (PDO $pdo, string $driver): void {
    $id = $driver === 'mysql' ? 'INT UNSIGNED PRIMARY KEY AUTO_INCREMENT' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fk = $driver === 'mysql' ? 'INT UNSIGNED' : 'INTEGER';
    $suffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

    $pdo->exec("CREATE TABLE users (
        id $id, name VARCHAR(100) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'cashier',
        active INTEGER NOT NULL DEFAULT 1, session_version INTEGER NOT NULL DEFAULT 1,
        last_login_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL
    )$suffix");
    $pdo->exec("CREATE TABLE login_attempts (
        throttle_key VARCHAR(64) PRIMARY KEY, attempts INTEGER NOT NULL DEFAULT 0,
        window_started INTEGER NOT NULL
    )$suffix");
    $pdo->exec("CREATE TABLE categories (
        id $id, name VARCHAR(80) NOT NULL UNIQUE, active INTEGER NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL
    )$suffix");
    $pdo->exec("CREATE TABLE suppliers (
        id $id, name VARCHAR(120) NOT NULL, contact VARCHAR(100) NULL,
        phone VARCHAR(40) NULL, email VARCHAR(190) NULL, address VARCHAR(255) NULL,
        active INTEGER NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL
    )$suffix");
    $pdo->exec("CREATE TABLE customers (
        id $id, name VARCHAR(120) NOT NULL, phone VARCHAR(40) NULL,
        email VARCHAR(190) NULL, address VARCHAR(255) NULL, active INTEGER NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL
    )$suffix");
    $pdo->exec("CREATE TABLE products (
        id $id, category_id $fk NULL, supplier_id $fk NULL,
        sku VARCHAR(64) NOT NULL UNIQUE, barcode VARCHAR(64) NULL UNIQUE,
        name VARCHAR(150) NOT NULL, unit VARCHAR(20) NOT NULL DEFAULT 'pcs',
        cost_price BIGINT NOT NULL DEFAULT 0, sell_price BIGINT NOT NULL DEFAULT 0,
        stock INTEGER NOT NULL DEFAULT 0, min_stock INTEGER NOT NULL DEFAULT 0,
        active INTEGER NOT NULL DEFAULT 1, version INTEGER NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
        CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
        CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
    )$suffix");
    $pdo->exec("CREATE TABLE sales (
        id $id, invoice_no VARCHAR(40) NOT NULL UNIQUE, customer_id $fk NULL, user_id $fk NOT NULL,
        subtotal BIGINT NOT NULL, discount BIGINT NOT NULL DEFAULT 0, total BIGINT NOT NULL,
        payment_method VARCHAR(20) NOT NULL, paid_amount BIGINT NOT NULL, change_amount BIGINT NOT NULL DEFAULT 0,
        status VARCHAR(20) NOT NULL DEFAULT 'completed', note VARCHAR(255) NULL,
        created_at DATETIME NOT NULL,
        CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
        CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
    )$suffix");
    $pdo->exec("CREATE TABLE sale_items (
        id $id, sale_id $fk NOT NULL, product_id $fk NOT NULL,
        product_name VARCHAR(150) NOT NULL, sku VARCHAR(64) NOT NULL,
        unit_price BIGINT NOT NULL, cost_price BIGINT NOT NULL DEFAULT 0,
        quantity INTEGER NOT NULL, line_total BIGINT NOT NULL,
        CONSTRAINT fk_sale_items_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
        CONSTRAINT fk_sale_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
    )$suffix");
    $pdo->exec("CREATE TABLE stock_movements (
        id $id, product_id $fk NOT NULL, user_id $fk NULL,
        type VARCHAR(20) NOT NULL, quantity INTEGER NOT NULL,
        stock_before INTEGER NOT NULL, stock_after INTEGER NOT NULL,
        reference_type VARCHAR(20) NULL, reference_id $fk NULL, note VARCHAR(255) NULL,
        created_at DATETIME NOT NULL,
        CONSTRAINT fk_stock_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
        CONSTRAINT fk_stock_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )$suffix");
    $pdo->exec("CREATE TABLE sales_returns (
        id $id, return_no VARCHAR(40) NOT NULL UNIQUE, sale_id $fk NOT NULL, user_id $fk NOT NULL,
        total BIGINT NOT NULL, reason VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL,
        CONSTRAINT fk_returns_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE RESTRICT,
        CONSTRAINT fk_returns_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
    )$suffix");
    $pdo->exec("CREATE TABLE sales_return_items (
        id $id, return_id $fk NOT NULL, sale_item_id $fk NOT NULL, product_id $fk NOT NULL,
        quantity INTEGER NOT NULL, unit_price BIGINT NOT NULL, line_total BIGINT NOT NULL,
        CONSTRAINT fk_return_items_return FOREIGN KEY (return_id) REFERENCES sales_returns(id) ON DELETE CASCADE,
        CONSTRAINT fk_return_items_sale_item FOREIGN KEY (sale_item_id) REFERENCES sale_items(id) ON DELETE RESTRICT,
        CONSTRAINT fk_return_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
    )$suffix");
    $pdo->exec("CREATE TABLE settings (
        setting_key VARCHAR(80) PRIMARY KEY, setting_value TEXT NOT NULL, updated_at DATETIME NOT NULL
    )$suffix");
    $pdo->exec("CREATE TABLE audit_logs (
        id $id, user_id $fk NULL, action VARCHAR(80) NOT NULL,
        entity VARCHAR(80) NOT NULL, entity_id $fk NULL, details TEXT NULL,
        created_at DATETIME NOT NULL,
        CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )$suffix");

    foreach ([
        'CREATE INDEX idx_products_name ON products(name)',
        'CREATE INDEX idx_products_stock ON products(active, stock)',
        'CREATE INDEX idx_sales_created ON sales(created_at)',
        'CREATE INDEX idx_sale_items_product ON sale_items(product_id)',
        'CREATE INDEX idx_stock_created ON stock_movements(created_at)',
        'CREATE INDEX idx_stock_reference ON stock_movements(reference_type, reference_id)',
        'CREATE INDEX idx_returns_sale ON sales_returns(sale_id)',
        'CREATE INDEX idx_audit_created ON audit_logs(created_at)',
    ] as $sql) {
        $pdo->exec($sql);
    }
};
