DROP DATABASE IF EXISTS bridal_boutique;
CREATE DATABASE bridal_boutique CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bridal_boutique;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(120) NOT NULL,
    city VARCHAR(120) NOT NULL,
    delivery_address VARCHAR(255) NOT NULL,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_customers_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE dresses (
    dress_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    dress_name VARCHAR(180) NOT NULL,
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
    CONSTRAINT fk_dresses_category FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    order_status ENUM('new','confirmed','in_progress','completed','cancelled') NOT NULL DEFAULT 'new',
    payment_method ENUM('card','cash_on_delivery') NOT NULL DEFAULT 'cash_on_delivery',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
);

CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    dress_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    size_selected INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_dress FOREIGN KEY (dress_id) REFERENCES dresses(dress_id)
);

INSERT INTO categories (category_name) VALUES
('Класичні'),
('Мінімалістичні'),
('Розкішні'),
('Бохо'),
('Для церемонії');

INSERT INTO dresses (category_id, dress_name, style, color, size_min, size_max, price, description, photo_url, in_stock, stock_count) VALUES
(1, 'Luna Grace', 'A-line', 'Ivory', 38, 48, 28900.00, 'Легка атласна сукня з м’яким корсетом і витонченим шлейфом.', NULL, 1, 4),
(2, 'Silk Whisper', 'Minimal', 'White', 36, 44, 25400.00, 'Сукня у мінімалістичному стилі з відкритою спинкою та чистими лініями.', NULL, 1, 3),
(3, 'Royal Bloom', 'Princess', 'Champagne', 38, 50, 41200.00, 'Пишна багатошарова спідниця, мереживний верх і делікатний блиск.', NULL, 1, 2),
(4, 'Ivory Meadow', 'Boho', 'Ivory', 40, 52, 23100.00, 'Бохо-силует із повітряним рукавом і ніжним квітковим мереживом.', NULL, 1, 5),
(1, 'Pearl Line', 'Mermaid', 'White', 36, 46, 36500.00, 'Елегантна сукня-русалка, що підкреслює фігуру і має довгий шлейф.', NULL, 1, 2);
