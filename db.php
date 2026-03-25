<?php
$host = "MySQL-8.0";
$dbname = "bridal_boutique";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ensure required catalog tables exist for fresh databases.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS categories (
            category_id INT AUTO_INCREMENT PRIMARY KEY,
            category_name VARCHAR(100) NOT NULL UNIQUE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS suppliers (
            supplier_id INT AUTO_INCREMENT PRIMARY KEY,
            supplier_name VARCHAR(160) NOT NULL,
            contact_person VARCHAR(120) NULL,
            phone VARCHAR(40) NULL,
            email VARCHAR(120) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS dresses (
            dress_id INT AUTO_INCREMENT PRIMARY KEY,
            category_id INT NOT NULL,
            supplier_id INT NULL,
            dress_name VARCHAR(180) NOT NULL,
            brand VARCHAR(120) NULL,
            style ENUM('A-line','Mermaid','Princess','Boho','Minimal') NOT NULL,
            color VARCHAR(60) NOT NULL DEFAULT 'Ivory',
            size_min INT NOT NULL DEFAULT 38,
            size_max INT NOT NULL DEFAULT 46,
            price DECIMAL(10,2) NOT NULL,
            description TEXT NOT NULL,
            photo_url VARCHAR(255) NULL,
            in_stock TINYINT(1) NOT NULL DEFAULT 1,
            stock_count INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_dresses_supplier_id (supplier_id),
            CONSTRAINT fk_dresses_category FOREIGN KEY (category_id) REFERENCES categories(category_id),
            CONSTRAINT fk_dresses_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    // Allow long external image URLs (Unsplash, CDN links, etc.).
    $photoColumnLengthStmt = $pdo->query(
        "SELECT CHARACTER_MAXIMUM_LENGTH
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'dresses'
           AND COLUMN_NAME = 'photo_url'
         LIMIT 1"
    );
    $photoColumnLength = (int)$photoColumnLengthStmt->fetchColumn();
    if ($photoColumnLength > 0 && $photoColumnLength < 1024) {
        $pdo->exec("ALTER TABLE dresses MODIFY photo_url VARCHAR(1024) NULL");
    }

    $brandColumnStmt = $pdo->query(
        "SELECT COUNT(*)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'dresses'
           AND COLUMN_NAME = 'brand'"
    );
    if ((int)$brandColumnStmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE dresses ADD COLUMN brand VARCHAR(120) NULL AFTER dress_name");
    }

    $supplierColumnStmt = $pdo->query(
        "SELECT COUNT(*)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'dresses'
           AND COLUMN_NAME = 'supplier_id'"
    );
    if ((int)$supplierColumnStmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE dresses ADD COLUMN supplier_id INT NULL AFTER category_id");
        $pdo->exec("ALTER TABLE dresses ADD INDEX idx_dresses_supplier_id (supplier_id)");
    }

    $supplierFkStmt = $pdo->query(
        "SELECT COUNT(*)
         FROM information_schema.REFERENTIAL_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = DATABASE()
           AND CONSTRAINT_NAME = 'fk_dresses_supplier'"
    );
    if ((int)$supplierFkStmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE dresses ADD CONSTRAINT fk_dresses_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id) ON DELETE SET NULL");
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS users (
            user_id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(120) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS customers (
            customer_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            full_name VARCHAR(120) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            email VARCHAR(120) NOT NULL,
            city VARCHAR(120) NOT NULL,
            delivery_address VARCHAR(255) NOT NULL,
            notes TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_customers_user_id (user_id),
            CONSTRAINT fk_customers_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS orders (
            order_id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT NOT NULL,
            total_amount DECIMAL(10,2) NOT NULL,
            order_status ENUM('new','confirmed','in_progress','completed','cancelled') NOT NULL DEFAULT 'new',
            payment_method ENUM('card','cash_on_delivery') NOT NULL DEFAULT 'cash_on_delivery',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_orders_customer_id (customer_id),
            CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS order_items (
            order_item_id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            dress_id INT NOT NULL,
            quantity INT NOT NULL DEFAULT 1,
            size_selected INT NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            INDEX idx_order_items_order_id (order_id),
            INDEX idx_order_items_dress_id (dress_id),
            CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
            CONSTRAINT fk_order_items_dress FOREIGN KEY (dress_id) REFERENCES dresses(dress_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $categoryCount = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    if ($categoryCount === 0) {
        $pdo->exec(
            "INSERT INTO categories (category_name) VALUES
            ('Класичні'),
            ('Мінімалістичні'),
            ('Розкішні'),
            ('Бохо'),
            ('Для церемонії')"
        );
    }

    $supplierCount = (int)$pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
    if ($supplierCount === 0) {
        $pdo->exec(
            "INSERT INTO suppliers (supplier_name, contact_person, phone, email) VALUES
            ('White Rose Atelier', 'Iryna Melnyk', '+380501111111', 'white.rose@example.com'),
            ('Luxe Bride Studio', 'Olena Kovtun', '+380502222222', 'luxe.bride@example.com'),
            ('Royal Veil House', 'Marta Hrytsenko', '+380503333333', 'royal.veil@example.com'),
            ('Boho Dream Supply', 'Anna Klymenko', '+380504444444', 'boho.dream@example.com'),
            ('Silk Line Partner', 'Sofia Bondar', '+380505555555', 'silk.line@example.com')"
        );
    }

    $dressCount = (int)$pdo->query("SELECT COUNT(*) FROM dresses")->fetchColumn();
    if ($dressCount === 0) {
        $pdo->exec(
            "INSERT INTO dresses (category_id, supplier_id, dress_name, brand, style, color, size_min, size_max, price, description, photo_url, in_stock, stock_count) VALUES
            (1, 1, 'Luna Grace', 'White Rose', 'A-line', 'Ivory', 38, 48, 28900.00, 'Легка атласна сукня з м’яким корсетом і витонченим шлейфом.', NULL, 1, 4),
            (2, 2, 'Silk Whisper', 'Silk Line', 'Minimal', 'White', 36, 44, 25400.00, 'Сукня у мінімалістичному стилі з відкритою спинкою та чистими лініями.', NULL, 1, 3),
            (3, 3, 'Royal Bloom', 'Royal Veil', 'Princess', 'Champagne', 38, 50, 41200.00, 'Пишна багатошарова спідниця, мереживний верх і делікатний блиск.', NULL, 1, 2),
            (4, 4, 'Ivory Meadow', 'Boho Dream', 'Boho', 'Ivory', 40, 52, 23100.00, 'Бохо-силует із повітряним рукавом і ніжним квітковим мереживом.', NULL, 1, 5),
            (1, 5, 'Pearl Line', 'Luxe Bride', 'Mermaid', 'White', 36, 46, 36500.00, 'Елегантна сукня-русалка, що підкреслює фігуру і має довгий шлейф.', NULL, 1, 2)"
        );
    }

    // Keep at least 10 products in every category.
    $stylesByCategory = [
        1 => ['A-line', 'Mermaid'],
        2 => ['Minimal', 'A-line'],
        3 => ['Princess', 'Mermaid'],
        4 => ['Boho', 'A-line'],
        5 => ['Princess', 'Minimal']
    ];
    $colors = ['Ivory', 'White', 'Champagne', 'Pearl', 'Blush'];
    $brands = ['White Rose', 'Luxe Bride', 'Royal Veil', 'Boho Dream', 'Silk Line'];
    $supplierIds = $pdo->query("SELECT supplier_id FROM suppliers ORDER BY supplier_id")->fetchAll(PDO::FETCH_COLUMN);
    $titlePrefixes = ['Elegance', 'Aurora', 'Velvet', 'Moonlight', 'Crystal', 'Amore', 'Belle', 'Pearl', 'Royal', 'Flora'];

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM dresses WHERE category_id = ?");
    $insertStmt = $pdo->prepare(
        "INSERT INTO dresses
        (category_id, supplier_id, dress_name, brand, style, color, size_min, size_max, price, description, photo_url, in_stock, stock_count)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)"
    );

    foreach ($stylesByCategory as $categoryId => $styles) {
        $countStmt->execute([$categoryId]);
        $currentCount = (int)$countStmt->fetchColumn();
        $toCreate = max(0, 10 - $currentCount);

        for ($i = 0; $i < $toCreate; $i++) {
            $style = $styles[$i % count($styles)];
            $color = $colors[($categoryId + $i) % count($colors)];
            $brand = $brands[($categoryId + $i) % count($brands)];
            $supplierId = !empty($supplierIds) ? (int)$supplierIds[($categoryId + $i) % count($supplierIds)] : null;
            $sizeMin = 36 + (($i + $categoryId) % 4) * 2;
            $sizeMax = $sizeMin + 10;
            $price = 21000 + ($categoryId * 2300) + ($i * 1200);
            $stock = 2 + (($i + $categoryId) % 5);
            $dressName = $titlePrefixes[$i % count($titlePrefixes)] . " " . $categoryId . "-" . ($currentCount + $i + 1);
            $description = "Вишукана весільна сукня у стилі {$style} з акцентом на комфорт, посадку та сучасну елегантність.";

            $insertStmt->execute([
                $categoryId,
                $supplierId,
                $dressName,
                $brand,
                $style,
                $color,
                $sizeMin,
                $sizeMax,
                $price,
                $description,
                null,
                $stock
            ]);
        }
    }

    $supplierFillStmt = $pdo->prepare("UPDATE dresses SET supplier_id = ? WHERE dress_id = ? AND supplier_id IS NULL");
    $brandFillStmt = $pdo->prepare("UPDATE dresses SET brand = ? WHERE dress_id = ? AND (brand IS NULL OR brand = '')");
    $dressSeedRows = $pdo->query("SELECT dress_id, category_id FROM dresses ORDER BY dress_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($dressSeedRows as $row) {
        $dressId = (int)$row['dress_id'];
        $categoryId = (int)$row['category_id'];
        if (!empty($supplierIds)) {
            $supplierId = (int)$supplierIds[$dressId % count($supplierIds)];
            $supplierFillStmt->execute([$supplierId, $dressId]);
        }
        $brand = $brands[$categoryId % count($brands)];
        $brandFillStmt->execute([$brand, $dressId]);
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS app_meta (
            meta_key VARCHAR(64) PRIMARY KEY,
            meta_value VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $metaInserted = $pdo->exec("INSERT IGNORE INTO app_meta (meta_key, meta_value) VALUES ('no_dress_photos', '1')");
    if ($metaInserted > 0) {
        $pdo->exec("UPDATE dresses SET photo_url = NULL");
    }

    // Seed default administrator account.
    $adminEmail = 'admin@bridal.local';
    $adminExistsStmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
    $adminExistsStmt->execute([$adminEmail]);
    if (!$adminExistsStmt->fetchColumn()) {
        $adminHash = password_hash('Admin123!', PASSWORD_BCRYPT);
        $adminInsertStmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'admin')");
        $adminInsertStmt->execute(['Site Administrator', $adminEmail, $adminHash]);
    }
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}
?>
