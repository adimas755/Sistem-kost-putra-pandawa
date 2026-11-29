
-- ============================================
-- TABEL: KAMAR
-- ============================================
CREATE TABLE IF NOT EXISTS kamar (
    id_kamar INT AUTO_INCREMENT PRIMARY KEY,
    no_kamar VARCHAR(10) NOT NULL,
    tipe VARCHAR(50) NOT NULL,
    tarif INT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABEL: PENGELOLA
-- ============================================
CREATE TABLE IF NOT EXISTS pengelola (
    id_pengelola INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABEL: PENGHUNI
-- ============================================
CREATE TABLE IF NOT EXISTS penghuni (
    id_penghuni INT AUTO_INCREMENT PRIMARY KEY,
    id_kamar INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20),
    no_ktp VARCHAR(20),
    tgl_masuk DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'aktif',
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    FOREIGN KEY (id_kamar) REFERENCES kamar(id_kamar) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABEL: TAGIHAN
-- ============================================
CREATE TABLE IF NOT EXISTS tagihan (
    id_tagihan INT AUTO_INCREMENT PRIMARY KEY,
    id_penghuni INT NOT NULL,
    periode VARCHAR(20) NOT NULL,
    jumlah INT NOT NULL,
    jatuh_tempo DATE NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'belum bayar',
    snap_token VARCHAR(255) DEFAULT NULL,
    order_id VARCHAR(100) DEFAULT NULL,
    FOREIGN KEY (id_penghuni) REFERENCES penghuni(id_penghuni) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABEL: PEMBAYARAN
-- ============================================
CREATE TABLE IF NOT EXISTS pembayaran (
    id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
    id_tagihan INT NOT NULL,
    id_pengelola INT NOT NULL,
    tgl_bayar DATE NOT NULL,
    jumlah_bayar INT NOT NULL,
    metode VARCHAR(30) NOT NULL,
    FOREIGN KEY (id_tagihan) REFERENCES tagihan(id_tagihan) ON DELETE CASCADE,
    FOREIGN KEY (id_pengelola) REFERENCES pengelola(id_pengelola) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABEL: TUNGGAKAN
-- ============================================
CREATE TABLE IF NOT EXISTS tunggakan (
    id_tunggakan INT AUTO_INCREMENT PRIMARY KEY,
    id_tagihan INT NOT NULL,
    sisa_tagihan INT NOT NULL,
    lama_hari INT NOT NULL DEFAULT 0,
    FOREIGN KEY (id_tagihan) REFERENCES tagihan(id_tagihan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABEL: KELUHAN
-- ============================================
CREATE TABLE IF NOT EXISTS keluhan (
    id_keluhan INT AUTO_INCREMENT PRIMARY KEY,
    id_penghuni INT NOT NULL,
    id_pengelola INT DEFAULT NULL,
    tgl_keluhan DATE NOT NULL,
    isi_keluhan TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'baru',
    FOREIGN KEY (id_penghuni) REFERENCES penghuni(id_penghuni) ON DELETE CASCADE,
    FOREIGN KEY (id_pengelola) REFERENCES pengelola(id_pengelola) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABEL: PENGAJUAN_PINDAH
-- ============================================
CREATE TABLE IF NOT EXISTS pengajuan_pindah (
    id_pengajuan INT AUTO_INCREMENT PRIMARY KEY,
    id_penghuni INT NOT NULL,
    id_kamar INT NOT NULL,
    tgl_pengajuan DATE NOT NULL,
    alasan TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    FOREIGN KEY (id_penghuni) REFERENCES penghuni(id_penghuni) ON DELETE CASCADE,
    FOREIGN KEY (id_kamar) REFERENCES kamar(id_kamar) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- SEED DATA: PENGELOLA (ADMIN)
-- Password: admin123 (hashed with password_hash)
-- ============================================
INSERT INTO pengelola (nama, username, password) VALUES ('Administrator', 'admin', '$2y$10$bXP0L7k4RnjsORkWwSCgB.uUl4Vg3.yvY2NdwD5HbPR2Xdoc845Qq');

-- ============================================
-- SEED DATA: KAMAR
-- ============================================
INSERT INTO kamar (no_kamar, tipe, tarif, status) VALUES
('A1', 'Standard', 800000, 'tersedia'),
('A2', 'Standard', 800000, 'tersedia'),
('A3', 'Standard', 800000, 'tersedia'),
('B1', 'Deluxe', 1200000, 'tersedia'),
('B2', 'Deluxe', 1200000, 'tersedia'),
('B3', 'Deluxe', 1200000, 'tersedia'),
('C1', 'Suite', 1800000, 'tersedia'),
('C2', 'Suite', 1800000, 'tersedia'),
('D1', 'Standard', 800000, 'maintenance'),
('D2', 'Deluxe', 1200000, 'tersedia');
