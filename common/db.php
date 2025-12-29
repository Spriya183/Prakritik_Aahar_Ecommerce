<?php
// common/db.php
// Database connection and auto-creation of schema for Organic Food Shop

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'prakratik_aahar';

try {
    // Connect to MySQL server without specifying the database first
    $pdo = new PDO("mysql:host=$DB_HOST;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // Select the database
    $pdo->exec("USE `$DB_NAME`");

    // Create tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin','user') NOT NULL DEFAULT 'user',
            status ENUM('active','inactive','blocked','pending','suspended') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            status ENUM('active','deleted') NOT NULL DEFAULT 'active'
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS places (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            status ENUM('active','deleted') NOT NULL DEFAULT 'active'
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) NOT NULL,
            stock INT NOT NULL,
            category_id INT NULL,
            place_id INT NULL,
            image VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
            CONSTRAINT fk_products_place FOREIGN KEY (place_id) REFERENCES places(id) ON DELETE SET NULL
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS address (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            country VARCHAR(100) NOT NULL,
            district VARCHAR(100) NOT NULL,
            city VARCHAR(100) NOT NULL,
            zip VARCHAR(20),
            address_line VARCHAR(255),
            status ENUM('active','deleted') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_address_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id VARCHAR(32) NOT NULL UNIQUE,
            user_id INT NULL,
            address_id INT NULL,
            total_amount DECIMAL(10,2) NOT NULL,
            status ENUM('Pending','Confirmed','Processing','Shipped','Delivered') NOT NULL DEFAULT 'Pending',
            payment_status ENUM('Pending','Paid','Failed') NOT NULL DEFAULT 'Pending',
            payment_method ENUM('COD','eSewa') NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_orders_address FOREIGN KEY (address_id) REFERENCES address(id) ON DELETE SET NULL,
            INDEX idx_order_id (order_id)
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_list (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id VARCHAR(32) NOT NULL,
            product_id INT NULL,
            quantity INT NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            CONSTRAINT fk_orderlist_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
            CONSTRAINT fk_orderlist_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cart (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            status ENUM('active','ordered') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cart_item (
            id INT AUTO_INCREMENT PRIMARY KEY,
            cart_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_cartitem_cart FOREIGN KEY (cart_id) REFERENCES cart(id) ON DELETE CASCADE,
            CONSTRAINT fk_cartitem_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payment (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id VARCHAR(32) NOT NULL,
            user_id INT NOT NULL,
            method ENUM('COD','eSewa') NOT NULL,
            status ENUM('Pending','Paid','Failed') NOT NULL DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_order (order_id),
            INDEX idx_user_id (user_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payment_transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id VARCHAR(32) NOT NULL,
            transaction_code VARCHAR(100),
            status VARCHAR(50),
            total_amount DECIMAL(10,2),
            response_data TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_order_id (order_id),
            INDEX idx_transaction_code (transaction_code)
        ) ENGINE=InnoDB;
    ");

    // Insert sample categories if table empty
    $catCount = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    if ($catCount == 0) {
        $pdo->exec("
            INSERT INTO categories (name) VALUES
            ('Vegetables'),
            ('Fruits'),
            ('Dairy'),
            ('Grains'),
            ('Herbs & Spices')
        ");
    }

    // Insert sample places if table empty
    $placeCount = $pdo->query("SELECT COUNT(*) FROM places")->fetchColumn();
    if ($placeCount == 0) {
        $pdo->exec("
            INSERT INTO places (name) VALUES
            ('Kathmandu'),
            ('Pokhara'),
            ('Chitwan'),
            ('Biratnagar'),
            ('Lalitpur')
        ");
    }

    // Insert default admin user if not exists
    $admin_email = 'admin@admin.com';
    $admin_exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $admin_exists->execute([$admin_email]);
    if (!$admin_exists->fetch()) {
        $admin_pass = password_hash('admin', PASSWORD_BCRYPT);
        $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)')
            ->execute(['admin', $admin_email, $admin_pass, 'admin']);
    }
} catch (PDOException $e) {
    // Handle errors gracefully
    die('Database error: ' . $e->getMessage());
}
