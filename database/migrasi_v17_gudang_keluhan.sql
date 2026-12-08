-- ============================================================================
--  TOP ERP v17 - Perbaikan Gudang sesuai "Update cek sistem 6 Desember 2026"
--  - Margin harga jual part READY per lokasi (aplikasi.margin_part)
--  - Surat Jalan / Delivery Order: no SJ manual, tanggal keluar, Purchase Order No,
--    kirim via, contact person, telp (WO, PO, Non PO)
--  - Penawaran: simpan price list & DNP sebagai acuan, nomor DO
--  Jalankan SETELAH backup. Aman dijalankan berulang.
-- ============================================================================
SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS top_add_col;
DELIMITER $$
CREATE PROCEDURE top_add_col(IN t VARCHAR(64), IN c VARCHAR(64), IN def TEXT)
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND TABLE_TYPE = 'BASE TABLE') = 1
     AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = c) = 0 THEN
    SET @s = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `', c, '` ', def); PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
  END IF;
END$$
DELIMITER ;

-- 1. Margin harga jual part READY (persen di atas DNP), per lokasi
CALL top_add_col('aplikasi', 'margin_part', 'DECIMAL(6,2) NOT NULL DEFAULT 0');

-- 2. Penawaran gudang: acuan harga
CALL top_add_col('tbl_wh_detail_estimasi_penawaran', 'price_list', 'DECIMAL(12,0) NOT NULL DEFAULT 0');
CALL top_add_col('tbl_wh_detail_estimasi_penawaran', 'dnp', 'DECIMAL(12,0) NOT NULL DEFAULT 0');

-- 3. Barang keluar Non PO
CALL top_add_col('tbl_wh_part_keluar', 'no_sj', 'VARCHAR(50) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar', 'id_penawaran', 'VARCHAR(25) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar', 'kirim_via', 'VARCHAR(50) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar', 'kontak', 'VARCHAR(50) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar', 'telp', 'VARCHAR(30) NOT NULL DEFAULT ''''');
ALTER TABLE tbl_wh_part_keluar MODIFY `tujuan` VARCHAR(150) NOT NULL DEFAULT '',
  MODIFY `keterangan` VARCHAR(250) NOT NULL DEFAULT '', MODIFY `no_po_cus` VARCHAR(100) NOT NULL DEFAULT '';
ALTER TABLE tbl_wh_detail_part_keluar MODIFY `nama_part` VARCHAR(100) NOT NULL DEFAULT '';
-- isi no_sj data lama dengan nomor lama agar cetak ulang tetap ada nomornya
UPDATE tbl_wh_part_keluar SET no_sj = id_keluar WHERE no_sj = '';

-- 4. Barang keluar PO
CALL top_add_col('tbl_wh_part_keluar_po', 'tgl_keluar', 'DATE NULL DEFAULT NULL');
CALL top_add_col('tbl_wh_part_keluar_po', 'no_po_cus', 'VARCHAR(100) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar_po', 'alamat', 'VARCHAR(250) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar_po', 'kirim_via', 'VARCHAR(50) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar_po', 'kontak', 'VARCHAR(50) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar_po', 'telp', 'VARCHAR(30) NOT NULL DEFAULT ''''');
ALTER TABLE tbl_wh_part_keluar_po MODIFY `keterangan` VARCHAR(250) NOT NULL DEFAULT '';
ALTER TABLE tbl_wh_detail_part_keluar_po MODIFY `nama_part` VARCHAR(100) NOT NULL DEFAULT '';
-- data lama: kolom tgl_po selama ini berisi tanggal input keluar
UPDATE tbl_wh_part_keluar_po SET tgl_keluar = tgl_po WHERE tgl_keluar IS NULL;

-- 5. Barang keluar WO
CALL top_add_col('tbl_wh_part_keluar_service', 'no_po_cus', 'VARCHAR(100) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar_service', 'kirim_via', 'VARCHAR(50) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar_service', 'kontak', 'VARCHAR(50) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_part_keluar_service', 'telp', 'VARCHAR(30) NOT NULL DEFAULT ''''');
ALTER TABLE tbl_wh_part_keluar_service MODIFY `no_sj` VARCHAR(50) NOT NULL DEFAULT '';
ALTER TABLE tbl_wh_detail_part_keluar_service MODIFY `nama_part` VARCHAR(100) NOT NULL DEFAULT '';

DROP PROCEDURE IF EXISTS top_add_col;

-- ---------------------------------------------------------------------------
-- 6. (v17b) Penawaran gudang: Use On (terikat Service Appointment) & potongan DP
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS top_add_col;
DELIMITER $$
CREATE PROCEDURE top_add_col(IN t VARCHAR(64), IN c VARCHAR(64), IN def TEXT)
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND TABLE_TYPE = 'BASE TABLE') = 1
     AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = c) = 0 THEN
    SET @s = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `', c, '` ', def); PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
  END IF;
END$$
DELIMITER ;
CALL top_add_col('tbl_wh_estimasi_penawaran', 'use_on', 'VARCHAR(25) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_estimasi_penawaran', 'potongan_dp', 'DECIMAL(14,0) NOT NULL DEFAULT 0');
DROP PROCEDURE IF EXISTS top_add_col;
