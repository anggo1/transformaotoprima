-- ============================================================================
--  TOP ERP v20 - Diskon DCVI per lokasi: Reguler / VOR / Courier
--  - Reguler  = kolom discount_jkt/cbt/sby yang sudah ada
--  - VOR      = kolom baru disc_vor_jkt/cbt/sby   (persen dari Price List)
--  - Courier  = kolom baru disc_cour_jkt/cbt/sby  (persen dari Price List)
--  - Penawaran: jenis harga REG / VOR / COUR (header & per part)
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

UPDATE tbl_wh_barang SET discount_jkt = '' WHERE discount_jkt IS NULL;
UPDATE tbl_wh_barang SET discount_cbt = '' WHERE discount_cbt IS NULL;
UPDATE tbl_wh_barang SET discount_sby = '' WHERE discount_sby IS NULL;
-- diskon reguler lama varchar(3) tidak muat desimal (mis. 37.5) -> dilebarkan
ALTER TABLE tbl_wh_barang MODIFY `discount_jkt` VARCHAR(8) NOT NULL DEFAULT '',
  MODIFY `discount_cbt` VARCHAR(8) NOT NULL DEFAULT '', MODIFY `discount_sby` VARCHAR(8) NOT NULL DEFAULT '';

CALL top_add_col('tbl_wh_barang', 'disc_vor_jkt', 'DECIMAL(6,2) NOT NULL DEFAULT 0');
CALL top_add_col('tbl_wh_barang', 'disc_vor_cbt', 'DECIMAL(6,2) NOT NULL DEFAULT 0');
CALL top_add_col('tbl_wh_barang', 'disc_vor_sby', 'DECIMAL(6,2) NOT NULL DEFAULT 0');
CALL top_add_col('tbl_wh_barang', 'disc_cour_jkt', 'DECIMAL(6,2) NOT NULL DEFAULT 0');
CALL top_add_col('tbl_wh_barang', 'disc_cour_cbt', 'DECIMAL(6,2) NOT NULL DEFAULT 0');
CALL top_add_col('tbl_wh_barang', 'disc_cour_sby', 'DECIMAL(6,2) NOT NULL DEFAULT 0');

CALL top_add_col('tbl_wh_estimasi_penawaran', 'jenis_harga', 'VARCHAR(10) NOT NULL DEFAULT ''REG''');
CALL top_add_col('tbl_wh_detail_estimasi_penawaran', 'jenis_harga', 'VARCHAR(10) NOT NULL DEFAULT ''REG''');

DROP PROCEDURE IF EXISTS top_add_col;
