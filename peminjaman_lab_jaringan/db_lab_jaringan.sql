-- ============================================================
-- Database  : db_lab_jaringan
-- Aplikasi  : Sistem Peminjaman Laboratorium Jaringan Sekolah
-- Cara pakai: Import file ini lewat phpMyAdmin (tab Import)
--             atau: mysql -u root < db_lab_jaringan.sql
-- ============================================================
CREATE DATABASE IF NOT EXISTS db_lab_jaringan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_lab_jaringan;
SET NAMES utf8mb4;
SET time_zone = '+07:00';

DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS alat;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id_user      INT NOT NULL AUTO_INCREMENT,
  nama_lengkap VARCHAR(100) NOT NULL,
  username     VARCHAR(50)  NOT NULL,
  password     VARCHAR(255) NOT NULL,
  role         ENUM('admin','guru','siswa') NOT NULL DEFAULT 'siswa',
  kelas        VARCHAR(30) NULL,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kategori (
  id_kategori   INT NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE alat (
  id_alat      INT NOT NULL AUTO_INCREMENT,
  kode_alat    VARCHAR(20)  NOT NULL,
  nama_alat    VARCHAR(100) NOT NULL,
  id_kategori  INT NOT NULL,
  jumlah_total INT NOT NULL DEFAULT 0,
  stok         INT NOT NULL DEFAULT 0,
  keterangan   VARCHAR(255) NULL,
  PRIMARY KEY (id_alat),
  UNIQUE KEY uq_kode (kode_alat),
  KEY idx_kategori (id_kategori),
  CONSTRAINT fk_alat_kategori FOREIGN KEY (id_kategori) REFERENCES kategori (id_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE peminjaman (
  id_peminjaman  INT NOT NULL AUTO_INCREMENT,
  id_alat        INT NOT NULL,
  id_user        INT NOT NULL,
  jumlah         INT NOT NULL,
  keperluan      VARCHAR(255) NOT NULL,
  tgl_pengajuan  DATE NOT NULL,
  durasi_menit   INT NOT NULL,
  waktu_pinjam   DATETIME NULL,
  batas_kembali  DATETIME NULL,
  waktu_kembali  DATETIME NULL,
  status         ENUM('menunggu','dipinjam','dikembalikan','ditolak') NOT NULL DEFAULT 'menunggu',
  kondisi_kembali ENUM('baik','rusak','hilang') NULL,
  catatan_petugas VARCHAR(255) NULL,
  id_petugas     INT NULL,
  PRIMARY KEY (id_peminjaman),
  KEY idx_alat (id_alat),
  KEY idx_user (id_user),
  KEY idx_status (status),
  CONSTRAINT fk_pinjam_alat   FOREIGN KEY (id_alat)    REFERENCES alat (id_alat),
  CONSTRAINT fk_pinjam_user   FOREIGN KEY (id_user)    REFERENCES users (id_user),
  CONSTRAINT fk_pinjam_petugas FOREIGN KEY (id_petugas) REFERENCES users (id_user) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun contoh (password disimpan ter-hash bcrypt)
--   admin / admin123   -> Laboran
--   guru1 / guru123    -> Guru
--   siswa1 / siswa123  -> Siswa
INSERT INTO users (id_user, nama_lengkap, username, password, role, kelas) VALUES
(1, 'Laboran Jaringan', 'admin',  '$2b$10$cuowQZFcvZL0OsnSvpmKteOQpXYhwDE33bQ6FQXIlTAfHCABRq8oW', 'admin', NULL),
(2, 'Bu Rina Wulandari', 'guru1', '$2b$10$DkY86gkN5x7CczDchX40eeFVKcIR5DQ.HKy7TU8iEJLmF/cFDRnze',  'guru',  NULL),
(3, 'Ahmad Fauzi',       'siswa1','$2b$10$Vucv7hx0yemAGOcYx4dMOOoaKKhs/yqrhmIgGkAGerKI.JS0T2K.6', 'siswa', 'XI TKJ 1');

INSERT INTO kategori (id_kategori, nama_kategori) VALUES
(1, 'Perangkat Jaringan Aktif'),
(2, 'Kabel & Konektor'),
(3, 'Peralatan Instalasi'),
(4, 'Perangkat Uji & Monitoring'),
(5, 'Komputer & Aksesori'),
(6, 'Ruangan');

INSERT INTO alat (id_alat, kode_alat, nama_alat, id_kategori, jumlah_total, stok, keterangan) VALUES
(1,  'NET-001', 'Router MikroTik hAP lite RB941',   1, 8,  8,  'Router untuk praktik dasar konfigurasi'),
(2,  'NET-002', 'Router MikroTik hEX RB750Gr3',     1, 6,  4,  'Router 5 port gigabit untuk routing & firewall'),
(3,  'NET-003', 'Switch TP-Link 8 Port',            1, 10, 10, 'Switch unmanaged 8 port'),
(4,  'NET-004', 'Switch Managed 24 Port',           1, 3,  3,  'Praktik VLAN dan trunking'),
(5,  'NET-005', 'Access Point Wireless',            1, 6,  6,  'Praktik jaringan nirkabel'),
(6,  'KBL-001', 'Kabel UTP Cat6 (roll 305 m)',      2, 3,  3,  'Satu roll per peminjaman'),
(7,  'KBL-002', 'Patch Cord UTP Cat6 1 meter',      2, 30, 30, 'Kabel jadi siap pakai'),
(8,  'KBL-003', 'Konektor RJ45 (pack isi 100)',     2, 10, 10, 'Habis pakai'),
(9,  'TLS-001', 'Crimping Tool RJ45',               3, 8,  8,  'Untuk pemasangan konektor RJ45'),
(10, 'TLS-002', 'Tang Stripper Kabel',              3, 6,  6,  'Pengupas kabel UTP'),
(11, 'TLS-003', 'Punch Down Tool',                  3, 4,  4,  'Pemasangan kabel ke patch panel'),
(12, 'UJI-001', 'LAN Tester',                       4, 6,  6,  'Uji kontinuitas kabel UTP'),
(13, 'UJI-002', 'Tone Generator & Probe',           4, 3,  3,  'Melacak jalur kabel'),
(14, 'KOM-001', 'Laptop Praktik',                   5, 12, 9,  'Laptop dengan Winbox & Packet Tracer'),
(15, 'RNG-001', 'Ruang Lab Jaringan 1',             6, 1,  1,  'Pemakaian ruang untuk praktik / ujian kompetensi');

-- Contoh transaksi (waktu relatif terhadap saat import)
INSERT INTO peminjaman
 (id_alat, id_user, jumlah, keperluan, tgl_pengajuan, durasi_menit, waktu_pinjam, batas_kembali, waktu_kembali, status, kondisi_kembali, catatan_petugas, id_petugas) VALUES
(2, 3, 2, 'Praktik konfigurasi routing statis', CURDATE(), 180, NOW() - INTERVAL 30 MINUTE, NOW() + INTERVAL 150 MINUTE, NULL, 'dipinjam', NULL, NULL, 1),
(9, 3, 1, 'Praktik pembuatan kabel straight & crossover', CURDATE(), 120, NULL, NULL, NULL, 'menunggu', NULL, NULL, NULL),
(15, 2, 1, 'Ujian kompetensi dasar jaringan kelas X', CURDATE() - INTERVAL 1 DAY, 120, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 22 HOUR, NOW() - INTERVAL 22 HOUR, 'dikembalikan', 'baik', NULL, 1),
(14, 2, 3, 'Simulasi jaringan dengan Packet Tracer', CURDATE() - INTERVAL 1 DAY, 240, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 20 HOUR, NULL, 'dipinjam', NULL, NULL, 1);
