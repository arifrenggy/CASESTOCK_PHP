<?php
// Koneksi database CASESTOCK.
// Default: MySQL/MariaDB (XAMPP) seperti semula.
// Alternatif lokal tanpa MySQL: jalankan dengan variabel lingkungan
// CASESTOCK_SQLITE=1, database SQLite dibuat otomatis di data/casestock.sqlite
// lengkap dengan tabel dan data contoh.

if (getenv('CASESTOCK_SQLITE')) {
    $dataDir = __DIR__ . '/../data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0755, true);
    }
    // Blokir akses web ke folder data (berisi file database).
    if (!file_exists($dataDir . '/.htaccess')) {
        file_put_contents($dataDir . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    $dbBaru = !file_exists($dataDir . '/casestock.sqlite');
    try {
        $pdo = new PDO('sqlite:' . $dataDir . '/casestock.sqlite');
        // SQLite: foreign key harus diaktifkan manual, kalau tidak
        // riwayat stok produk yang dihapus menjadi yatim.
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            sku VARCHAR(40) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            phone_model VARCHAR(100) NOT NULL,
            brand VARCHAR(60) DEFAULT '',
            color VARCHAR(40) DEFAULT '',
            price DECIMAL(12,2) NOT NULL DEFAULT 0,
            stock INT NOT NULL DEFAULT 0,
            daily_demand DECIMAL(10,2) NOT NULL DEFAULT 0,
            lead_time INT NOT NULL DEFAULT 1,
            safety_stock INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS stock_movements (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
            type VARCHAR(3) NOT NULL,
            quantity INT NOT NULL,
            note VARCHAR(255) DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        if ($dbBaru && (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0) {
            // Admin demo: username admin, password admin123
            $pdo->prepare('INSERT INTO admins(username,password_hash) VALUES(?,?)')
                ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT)]);
        }
        if ($dbBaru && (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
            $seed = $pdo->prepare('INSERT INTO products(sku,name,phone_model,brand,color,price,stock,daily_demand,lead_time,safety_stock) VALUES(?,?,?,?,?,?,?,?,?,?)');
            foreach ([
                ['CS-001', 'Softcase Transparan', 'iPhone 13', 'Generic', 'Clear', 35000, 18, 2, 3, 5],
                ['CS-002', 'Silicone Case', 'Samsung A15', 'Generic', 'Black', 45000, 8, 3, 4, 4],
                ['CS-003', 'Case Motif Floral', 'Redmi Note 13', 'Generic', 'Pink', 50000, 25, 1, 5, 3],
            ] as $row) {
                $seed->execute($row);
            }
        }
    } catch (PDOException $e) {
        error_log('CASESTOCK SQLite: ' . $e->getMessage());
        die('Koneksi database gagal. Periksa folder data/ dapat ditulis server.');
    }
} else {
    $host = getenv('CASESTOCK_DB_HOST') ?: 'localhost';
    $db   = getenv('CASESTOCK_DB_NAME') ?: 'casestock';
    $user = getenv('CASESTOCK_DB_USER') ?: 'root';
    $pass = getenv('CASESTOCK_DB_PASS') ?: '';
    $charset = 'utf8mb4';
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        error_log('CASESTOCK MySQL: ' . $e->getMessage());
        die('Koneksi database gagal. Pastikan MySQL aktif dan database casestock sudah dibuat.');
    }
}
