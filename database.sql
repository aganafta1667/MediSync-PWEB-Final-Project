CREATE DATABASE IF NOT EXISTS `db_klinik` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_klinik`;

-- Database MediSync
DROP TABLE IF EXISTS kunjungan;
DROP TABLE IF EXISTS jadwal_praktik;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','dokter','pasien') NOT NULL,
  spesialisasi VARCHAR(100) NULL,
  no_hp VARCHAR(20) NULL,
  alamat VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE jadwal_praktik (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dokter_id INT NOT NULL,
  hari VARCHAR(10) NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  FOREIGN KEY (dokter_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE kunjungan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pasien_id INT NOT NULL,
  dokter_id INT NOT NULL,
  jadwal_id INT NOT NULL,
  tanggal_kunjungan DATE NOT NULL,
  keluhan TEXT NOT NULL,
  diagnosa TEXT NULL,
  resep_obat TEXT NULL,
  status ENUM('Menunggu','Selesai','Batal') NOT NULL DEFAULT 'Menunggu',
  FOREIGN KEY (pasien_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (dokter_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (jadwal_id) REFERENCES jadwal_praktik(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Data dummy
INSERT INTO users (id, nama, username, password, role, spesialisasi, no_hp, alamat) VALUES
(1, 'Administrator', 'admin', '$2y$10$GJFZF4hf/oBusbACFuL1qOHXBfZ0tmhJ8Jn4olMwefSIrjMab./pC', 'admin', NULL, '081200000001', 'Kantor MediSync'),
(2, 'dr. Cleve Antonius', 'dokter1', '$2y$10$qwaYyackVSGbETIOxqHgfOJAOwmQFZxRobUhNpVBKbhFolfD3b/py', 'dokter', 'Dokter Umum', '081200000002', 'Jl. Mawar No. 5, Surabaya'),
(3, 'dr. Cynthia Nirmala, Sp.A', 'dokter2', '$2y$10$qwaYyackVSGbETIOxqHgfOJAOwmQFZxRobUhNpVBKbhFolfD3b/py', 'dokter', 'Spesialis Anak', '081200000003', 'Jl. Melati No. 8, Surabaya'),
(4, 'Christoper Pratama', 'pasien1', '$2y$10$SpWlhjEQeA3KClTjNpSOhewQ6jcLj9fTbCXoMZXXxxjquS9ljDQDq', 'pasien', NULL, '081300000004', 'Jl. Kenanga No. 12, Surabaya'),
(5, 'Arunika Kirana', 'pasien2', '$2y$10$SpWlhjEQeA3KClTjNpSOhewQ6jcLj9fTbCXoMZXXxxjquS9ljDQDq', 'pasien', NULL, '081300000005', 'Jl. Anggrek No. 3, Sidoarjo');

INSERT INTO jadwal_praktik (id, dokter_id, hari, jam_mulai, jam_selesai) VALUES
(1, 2, 'Senin', '08:00:00', '12:00:00'),
(2, 2, 'Rabu', '08:00:00', '12:00:00'),
(3, 3, 'Selasa', '13:00:00', '17:00:00'),
(4, 3, 'Kamis', '13:00:00', '17:00:00');

INSERT INTO kunjungan (pasien_id, dokter_id, jadwal_id, tanggal_kunjungan, keluhan, diagnosa, resep_obat, status) VALUES
(4, 2, 1, '2026-12-07', 'Demam dan batuk sejak 3 hari.', 'Infeksi saluran pernapasan atas (ISPA).', 'Paracetamol 500 mg 3x1\nAmbroxol 30 mg 3x1', 'Selesai'),
(5, 3, 3, '2026-12-15', 'Anak demam dan nafsu makan menurun.', NULL, NULL, 'Menunggu'),
(4, 3, 4, '2026-12-17', 'Konsultasi imunisasi anak.', NULL, NULL, 'Menunggu'),
(5, 2, 2, '2026-12-02', 'Sakit kepala berulang.', NULL, NULL, 'Batal');
