-- TOP ERP v12 - Riwayat Pengguna. OPSIONAL: tabel & menu dibuat otomatis saat aplikasi pertama kali dibuka.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS tbl_log_aktivitas (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  waktu DATETIME NOT NULL,
  id_user INT NOT NULL DEFAULT 0, username VARCHAR(50) NOT NULL DEFAULT '', nama VARCHAR(80) NOT NULL DEFAULT '',
  id_level INT NOT NULL DEFAULT 0, nama_level VARCHAR(60) NOT NULL DEFAULT '', lokasi VARCHAR(40) NOT NULL DEFAULT '',
  kategori VARCHAR(20) NOT NULL DEFAULT 'lihat', modul VARCHAR(60) NOT NULL DEFAULT '', nama_menu VARCHAR(80) NOT NULL DEFAULT '', aksi VARCHAR(60) NOT NULL DEFAULT '',
  keterangan VARCHAR(255) NOT NULL DEFAULT '', ref VARCHAR(100) NOT NULL DEFAULT '',
  metode VARCHAR(8) NOT NULL DEFAULT 'GET', url VARCHAR(255) NOT NULL DEFAULT '', data MEDIUMTEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'berhasil', pesan VARCHAR(255) NOT NULL DEFAULT '', kode_http SMALLINT NOT NULL DEFAULT 200, durasi_ms INT NOT NULL DEFAULT 0,
  ip VARCHAR(45) NOT NULL DEFAULT '', perangkat VARCHAR(60) NOT NULL DEFAULT '', user_agent VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id), KEY idx_la_waktu (waktu), KEY idx_la_user (id_user, waktu), KEY idx_la_kat (kategori, waktu), KEY idx_la_modul (modul, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS tbl_log_setting (kunci VARCHAR(40) NOT NULL PRIMARY KEY, nilai VARCHAR(255) NOT NULL DEFAULT '') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- menu "Riwayat Pengguna" di Management User, hak akses disalin dari Daftar Pengguna
INSERT INTO tbl_submenu (nama_submenu, link, icon, id_menu, is_active, urutan)
SELECT 'Riwayat Pengguna', 'RiwayatPengguna', 'fas fa-history', r.id_menu, 'Y', 99
FROM (SELECT id_menu FROM tbl_submenu WHERE link = 'user' LIMIT 1) r
WHERE NOT EXISTS (SELECT 1 FROM tbl_submenu WHERE link = 'RiwayatPengguna');
INSERT INTO tbl_akses_submenu (id_level, id_submenu, view_level, add_level, edit_level, delete_level, print_level, upload_level)
SELECT a.id_level, s.id_submenu, a.view_level, a.add_level, a.edit_level, a.delete_level, a.print_level, a.upload_level
FROM tbl_submenu s JOIN tbl_submenu u ON u.link = 'user' JOIN tbl_akses_submenu a ON a.id_submenu = u.id_submenu
WHERE s.link = 'RiwayatPengguna' AND NOT EXISTS (SELECT 1 FROM tbl_akses_submenu b WHERE b.id_level = a.id_level AND b.id_submenu = s.id_submenu);
