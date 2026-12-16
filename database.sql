CREATE DATABASE IF NOT EXISTS kopi;
USE kopi;

-- 0. Pengguna (login & peran)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('Owner', 'Admin', 'Kasir') NOT NULL
) ENGINE=InnoDB;

-- 1. Master Menu
CREATE TABLE menus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_menu VARCHAR(100) NOT NULL,
    kategori ENUM('Kopi', 'Non-Kopi', 'Makanan') NOT NULL,
    harga INT NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    gambar VARCHAR(255) NULL
) ENGINE=InnoDB;

-- 2. Transaksi (header nota)
CREATE TABLE transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(20) NOT NULL UNIQUE,
    nama_pelanggan VARCHAR(100) NOT NULL,
    user_id INT NULL,
    total_bayar INT NOT NULL DEFAULT 0,
    tanggal_transaksi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transaksi_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. Detail Transaksi (rincian item per nota)
CREATE TABLE detail_transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT NOT NULL,
    menu_id INT NOT NULL,
    harga_satuan INT NOT NULL,
    jumlah INT NOT NULL,
    subtotal INT NOT NULL,
    CONSTRAINT fk_detail_transaksi
        FOREIGN KEY (transaksi_id) REFERENCES transaksi(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_detail_menu
        FOREIGN KEY (menu_id) REFERENCES menus(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Contoh data menu (boleh dihapus)
INSERT INTO menus (nama_menu, kategori, harga, stok) VALUES
('Kopi Susu Gula Aren', 'Kopi', 18000, 20),
('Americano', 'Kopi', 15000, 15),
('Matcha Latte', 'Non-Kopi', 22000, 10),
('Roti Bakar', 'Makanan', 12000, 8);

-- Akun awal (password: owner123 / admin123 / kasir123) -> WAJIB diganti lewat menu PENGGUNA
INSERT INTO users (username, password, nama_lengkap, role) VALUES
('owner', '$2y$10$9CSvHxrMpIDOuPY1xbAuaebhvFZ06MQxeMvgRkdmBebI0D9UdIKY.', 'Pimpinan Kedai', 'Owner'),
('admin', '$2y$10$d3dJoMRkcoQ7c0/W3Bn2muNhZ3GSbc.35isIVxXu3MJOCRtmONepi', 'Admin Toko', 'Admin'),
('kasir', '$2y$10$SF6cRTezMotF5BOhWfDfb.UmOgE0wyM0YKT8lqfym9b0I3Q6B8dLG', 'Kasir 1', 'Kasir');
