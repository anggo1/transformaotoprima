-- ============================================================================
--  TOP ERP v13 - Customer tunggal (master After Sales) + kelompok customer,
--               report stock opname baru.
--  Jalankan SETELAH backup (lihat BACA_DULU). Aman dijalankan berulang.
--  Butuh MySQL 8 / MariaDB 10.3+ (REGEXP_REPLACE).
-- ============================================================================
SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS top_add_col;
DROP PROCEDURE IF EXISTS top_add_idx;
DELIMITER $$
CREATE PROCEDURE top_add_col(IN t VARCHAR(64), IN c VARCHAR(64), IN def TEXT)
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND TABLE_TYPE = 'BASE TABLE') = 1
     AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = c) = 0 THEN
    SET @s = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `', c, '` ', def); PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
  END IF;
END$$
CREATE PROCEDURE top_add_idx(IN t VARCHAR(64), IN i VARCHAR(64), IN cols VARCHAR(200))
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND TABLE_TYPE = 'BASE TABLE') = 1
     AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND INDEX_NAME = i) = 0 THEN
    SET @s = CONCAT('ALTER TABLE `', t, '` ADD INDEX `', i, '` (', cols, ')'); PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
  END IF;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------------
-- 1. Master customer (menu After Sales > Customer) + kelompok
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tbl_customer_kelompok (
  id INT NOT NULL AUTO_INCREMENT, nama VARCHAR(40) NOT NULL, urutan INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id), UNIQUE KEY uk_ckel_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO tbl_customer_kelompok (nama, urutan) VALUES
 ('Bus & Pariwisata', 1), ('Transportasi & Logistik', 2), ('Industri, Tambang & Kontraktor', 3), ('Pemerintahan', 4),
 ('BUMN & Pelabuhan', 5), ('Dealer & Otomotif', 6), ('Pendidikan & Lembaga', 7), ('Perorangan', 8), ('Internal / Cabang', 9), ('Lainnya', 99);

CALL top_add_col('tbl_customer', 'kelompok', 'VARCHAR(40) NOT NULL DEFAULT '''' AFTER `detail`');
CALL top_add_col('tbl_customer', 'dibuat_pada', 'DATETIME NULL DEFAULT NULL');
CALL top_add_idx('tbl_customer', 'idx_cus_kode', '`kode_cus`');
CALL top_add_idx('tbl_customer', 'idx_cus_kelompok', '`kelompok`');

-- kelompok awal ditebak dari kolom "Detail" (bidang usaha); bisa diubah di menu Customer
UPDATE tbl_customer SET kelompok = CASE
  WHEN UPPER(CONCAT(detail, ' ', nama_cus)) REGEXP 'PARIWISATA|TOUR|TRAVEL|OTO ?BUS|BUS|^PO ' THEN 'Bus & Pariwisata'
  WHEN UPPER(CONCAT(detail, ' ', nama_cus)) REGEXP 'PEMERINTAH|PEMERTINTAH|DINAS|KABUPATEN|PROVINSI|KOTA ' THEN 'Pemerintahan'
  WHEN UPPER(CONCAT(detail, ' ', nama_cus)) REGEXP 'PELINDO|PORT|PELABUHAN|DAMKAR|PERTAMINA|PLN|BUMN' THEN 'BUMN & Pelabuhan'
  WHEN UPPER(CONCAT(detail, ' ', nama_cus)) REGEXP 'DEALER|AUTOMOBIL|MOTOR' THEN 'Dealer & Otomotif'
  WHEN UPPER(CONCAT(detail, ' ', nama_cus)) REGEXP 'PENDIDIKAN|UNIVERSITAS|SEKOLAH|YAYASAN' THEN 'Pendidikan & Lembaga'
  WHEN UPPER(CONCAT(detail, ' ', nama_cus)) REGEXP 'TRANSPORT|TRANSFORT|ANGKUTAN|LOGISTIK|TRUCK|TRUK|BBM|EKSPEDISI' THEN 'Transportasi & Logistik'
  WHEN UPPER(CONCAT(detail, ' ', nama_cus)) REGEXP 'KONTRAKTOR|MINING|TAMBANG|INDUSTRI|ENERGI|MESIN|PLANTATION|GAS|KSO' THEN 'Industri, Tambang & Kontraktor'
  ELSE 'Lainnya' END
WHERE kelompok = '';

-- ---------------------------------------------------------------------------
-- 2. Customer gudang lama (bila server belum menjalankan v8): pindahkan ke master
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS top_satukan_customer;
DELIMITER $$
CREATE PROCEDURE top_satukan_customer()
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_wh_customer' AND TABLE_TYPE = 'BASE TABLE') = 1 THEN
    -- customer gudang yang namanya belum ada di master dibuat baru
    INSERT INTO tbl_customer (kode_cus, kode_nama, nama_cus, detail, kelompok, alamat, kota, no_tlp, no_fax, tlp_person, kode_akun, nama_akun, status_akun, lawan_kode_akun, lawan_nama_akun)
    SELECT CONCAT('CS-', LPAD((SELECT IFNULL(MAX(CAST(SUBSTRING(kode_cus, 4) AS UNSIGNED)), 0) FROM tbl_customer WHERE kode_cus LIKE 'CS-%') + (@r := @r + 1), 4, '0')),
           '', w.nama_cus, 'Pindahan customer gudang', 'Lainnya', IFNULL(w.alamat, ''), IFNULL(w.kota, ''), IFNULL(w.no_tlp, ''), '', IFNULL(w.tlp_person, ''), '', '', '', '', ''
    FROM tbl_wh_customer w, (SELECT @r := 0) z
    WHERE NOT EXISTS (SELECT 1 FROM tbl_customer c WHERE UPPER(TRIM(c.nama_cus)) = UPPER(TRIM(w.nama_cus)) COLLATE utf8mb4_general_ci);
    -- ganti kode gudang di transaksi gudang menjadi kode master (dicocokkan lewat nama)
    UPDATE tbl_wh_estimasi_penawaran t JOIN tbl_wh_customer w ON w.kode_cus = t.id_customer COLLATE utf8mb4_general_ci
      JOIN tbl_customer c ON UPPER(TRIM(c.nama_cus)) = UPPER(TRIM(w.nama_cus)) COLLATE utf8mb4_general_ci SET t.id_customer = c.kode_cus;
    UPDATE tbl_wh_po_masuk t JOIN tbl_wh_customer w ON w.kode_cus = t.customer COLLATE utf8mb4_general_ci
      JOIN tbl_customer c ON UPPER(TRIM(c.nama_cus)) = UPPER(TRIM(w.nama_cus)) COLLATE utf8mb4_general_ci SET t.customer = c.kode_cus;
    UPDATE tbl_wh_part_keluar_po t JOIN tbl_wh_customer w ON w.kode_cus = t.kode_cus COLLATE utf8mb4_general_ci
      JOIN tbl_customer c ON UPPER(TRIM(c.nama_cus)) = UPPER(TRIM(w.nama_cus)) COLLATE utf8mb4_general_ci SET t.kode_cus = c.kode_cus, t.nama_cus = c.nama_cus;
    RENAME TABLE tbl_wh_customer TO tbl_wh_customer_lama;
  END IF;
END$$
DELIMITER ;
CALL top_satukan_customer();
DROP PROCEDURE IF EXISTS top_satukan_customer;
-- kode program v13 tidak lagi memakai tbl_wh_customer; VIEW kompatibilitas dihapus (lihat skrip hapus tabel)
DROP VIEW IF EXISTS tbl_wh_customer;

-- ---------------------------------------------------------------------------
-- 3. Marketing: Chasis kini mengacu ke master customer (kode_cus)
-- ---------------------------------------------------------------------------
CALL top_add_col('tbl_mk_chasis', 'kode_cus', 'VARCHAR(15) NOT NULL DEFAULT '''' AFTER `thn_produksi`');
-- cocokkan nama yang sama persis (abaikan PT/CV/PO, titik, koma, spasi, huruf besar-kecil)
UPDATE tbl_mk_chasis m JOIN tbl_customer c
  ON REGEXP_REPLACE(REGEXP_REPLACE(UPPER(TRIM(m.nama_customer)), '^(PT|CV|PO|UD)[ .]+', ''), '[^A-Z0-9]', '')
   = REGEXP_REPLACE(REGEXP_REPLACE(UPPER(TRIM(c.nama_cus)), '^(PT|CV|PO|UD)[ .]+', ''), '[^A-Z0-9]', '') COLLATE utf8mb4_general_ci
SET m.kode_cus = c.kode_cus, m.nama_customer = c.nama_cus
WHERE m.kode_cus = '' AND TRIM(m.nama_customer) <> '';
UPDATE tbl_mk_chasis_retail m JOIN tbl_customer c
  ON REGEXP_REPLACE(REGEXP_REPLACE(UPPER(TRIM(m.nama_customer)), '^(PT|CV|PO|UD)[ .]+', ''), '[^A-Z0-9]', '')
   = REGEXP_REPLACE(REGEXP_REPLACE(UPPER(TRIM(c.nama_cus)), '^(PT|CV|PO|UD)[ .]+', ''), '[^A-Z0-9]', '') COLLATE utf8mb4_general_ci
SET m.kode_cus = c.kode_cus
WHERE m.kode_cus = '' AND TRIM(m.nama_customer) <> '';
-- nama yang belum cocok dihubungkan lewat menu After Sales > Customer > "Hubungkan data"

-- ---------------------------------------------------------------------------
-- 4. Indeks agar ringkasan transaksi per customer cepat
-- ---------------------------------------------------------------------------
CALL top_add_idx('tbl_after_sales', 'idx_as_customer', '`customer`');
CALL top_add_idx('tbl_af_estimasi_penawaran', 'idx_afe_customer', '`id_customer`');
CALL top_add_idx('tbl_wh_estimasi_penawaran', 'idx_whe_customer', '`id_customer`');
CALL top_add_idx('tbl_wh_po_masuk', 'idx_whpm_customer', '`customer`');
CALL top_add_idx('tbl_wh_part_keluar_po', 'idx_whkp_customer', '`kode_cus`');
CALL top_add_idx('tbl_mk_chasis', 'idx_mkc_customer', '`kode_cus`');
CALL top_add_idx('tbl_mk_chasis_retail', 'idx_mkcr_customer', '`kode_cus`');

-- ---------------------------------------------------------------------------
-- 5. Stock opname: satu sistem (menu "Stock Opname (Baru)" menjadi "Stock Opname")
--    Menu lama dinonaktifkan (data lama tetap bisa dilihat di Report Stok Opname > tab Arsip lama).
-- ---------------------------------------------------------------------------
UPDATE tbl_submenu SET is_active = 'N' WHERE link = 'StokOpname';
UPDATE tbl_submenu SET nama_submenu = 'Stock Opname' WHERE link = 'OpnameStok';
UPDATE tbl_submenu SET nama_submenu = 'Report Stock Opname', icon = 'fas fa-clipboard-check' WHERE link = 'ReportOpname';
CALL top_add_idx('tbl_wh_so', 'idx_so_tgl', '`tgl`');

DROP PROCEDURE IF EXISTS top_add_col;
DROP PROCEDURE IF EXISTS top_add_idx;

SELECT kelompok, COUNT(*) AS jumlah_customer FROM tbl_customer GROUP BY kelompok ORDER BY kelompok;
SELECT COUNT(*) AS chasis_terhubung FROM tbl_mk_chasis WHERE kode_cus <> '';
SELECT nama_customer AS chasis_belum_terhubung, COUNT(*) AS unit FROM tbl_mk_chasis WHERE kode_cus = '' AND TRIM(nama_customer) <> '' GROUP BY nama_customer ORDER BY unit DESC;
-- selesai v13
