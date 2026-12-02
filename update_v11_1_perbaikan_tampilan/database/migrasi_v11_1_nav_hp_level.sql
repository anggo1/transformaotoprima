-- TOP ERP v11.1 - navigasi bawah HP (menu mengambang) per level pengguna
-- Opsional: tabel ini juga dibuat otomatis saat Administrator pertama kali menyimpan.
CREATE TABLE IF NOT EXISTS tbl_nav_hp_level (
  id_level   INT NOT NULL PRIMARY KEY,
  data       TEXT,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
