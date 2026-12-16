CREATE DATABASE IF NOT EXISTS casestock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE casestock;

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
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
);

CREATE TABLE IF NOT EXISTS stock_movements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  type ENUM('IN','OUT') NOT NULL,
  quantity INT NOT NULL,
  note VARCHAR(255) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Admin demo: username admin, password admin123
INSERT INTO admins(username,password_hash)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ3J2z7s6uO9n1rK2P5b0r0f0f0f0f0f0f0f0f0f0f')
ON DUPLICATE KEY UPDATE username=username;

-- Contoh data casing
INSERT IGNORE INTO products(sku,name,phone_model,brand,color,price,stock,daily_demand,lead_time,safety_stock)
VALUES
('CS-001','Softcase Transparan','iPhone 13','Generic','Clear',35000,18,2,3,5),
('CS-002','Silicone Case','Samsung A15','Generic','Black',45000,8,3,4,4),
('CS-003','Case Motif Floral','Redmi Note 13','Generic','Pink',50000,25,1,5,3);
