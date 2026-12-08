-- ============================================================================
--  TOP ERP v28 - ACC invoice oleh Finance, upload TTD & faktur pajak, lihat invoice untuk
--  Gudang / Service / Marketing, penawaran walk-in & nomor bulanan, persetujuan Foreman,
--  DO service, BAST kendaraan, skip WO di barang keluar.
--  Jalankan SETELAH migrasi_v27_invoice.sql. Backup dulu. Aman dijalankan berulang.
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

-- 1. Invoice: draft -> diajukan -> ACC (Finance) -> scan TTD / faktur pajak
CREATE TABLE IF NOT EXISTS tbl_acc_invoice_draft (
  id int NOT NULL AUTO_INCREMENT, no_draft varchar(20) NOT NULL, status varchar(10) NOT NULL DEFAULT 'DRAFT',
  sumber varchar(5) NOT NULL DEFAULT '', kontak varchar(100) NOT NULL DEFAULT '', tanggal date NULL DEFAULT NULL, total decimal(18,2) NOT NULL DEFAULT 0,
  ringkas varchar(255) NOT NULL DEFAULT '', data mediumtext NULL, catatan varchar(255) NOT NULL DEFAULT '',
  dibuat_oleh varchar(50) NOT NULL DEFAULT '', dibuat_pada datetime NULL DEFAULT NULL, diajukan_oleh varchar(50) NOT NULL DEFAULT '', diajukan_pada datetime NULL DEFAULT NULL,
  acc_oleh varchar(50) NOT NULL DEFAULT '', acc_pada datetime NULL DEFAULT NULL, id_faktur int NULL DEFAULT NULL,
  PRIMARY KEY (id), UNIQUE KEY uk_inv_draft (no_draft), KEY idx_inv_draft_st (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS tbl_acc_invoice_draft_dok (
  id int NOT NULL AUTO_INCREMENT, id_draft int NOT NULL, sumber varchar(5) NOT NULL, no_dok varchar(60) NOT NULL,
  PRIMARY KEY (id), KEY idx_idd_draft (id_draft), KEY idx_idd_dok (sumber, no_dok)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS tbl_acc_invoice_info (
  id_faktur int NOT NULL, id_draft int NULL DEFAULT NULL, acc_oleh varchar(50) NOT NULL DEFAULT '', acc_pada datetime NULL DEFAULT NULL,
  ttd_file varchar(120) NOT NULL DEFAULT '', ttd_oleh varchar(50) NOT NULL DEFAULT '', ttd_pada datetime NULL DEFAULT NULL,
  fp_file varchar(120) NOT NULL DEFAULT '', fp_oleh varchar(50) NOT NULL DEFAULT '', fp_pada datetime NULL DEFAULT NULL,
  PRIMARY KEY (id_faktur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. After Sales: nomor DO service, persetujuan Foreman di part request
CALL top_add_col('tbl_after_sales', 'do_no', 'VARCHAR(40) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_after_sales_part_request', 'foreman_oleh', 'VARCHAR(50) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_after_sales_part_request', 'foreman_pada', 'DATETIME NULL DEFAULT NULL');

-- 3. Gudang: WO yang di-skip dari daftar barang keluar WO
CREATE TABLE IF NOT EXISTS tbl_wh_wo_skip (
  wo_no varchar(25) NOT NULL, alasan varchar(255) NOT NULL DEFAULT '', oleh varchar(50) NOT NULL DEFAULT '', pada datetime NULL DEFAULT NULL, PRIMARY KEY (wo_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Marketing: Berita Acara Serah Terima kendaraan
CREATE TABLE IF NOT EXISTS tbl_mk_bast (
  id int NOT NULL AUTO_INCREMENT, id_penjualan int NOT NULL, no_bast varchar(40) NOT NULL, tanggal datetime NOT NULL,
  penerima varchar(100) NOT NULL DEFAULT '', hubungan varchar(60) NOT NULL DEFAULT '', no_identitas varchar(40) NOT NULL DEFAULT '', telp varchar(30) NOT NULL DEFAULT '',
  km varchar(15) NOT NULL DEFAULT '', bbm varchar(15) NOT NULL DEFAULT '', lokasi_serah varchar(150) NOT NULL DEFAULT '', kelengkapan text NULL, catatan varchar(255) NOT NULL DEFAULT '',
  foto varchar(120) NOT NULL DEFAULT '', diserahkan_oleh varchar(60) NOT NULL DEFAULT '', dibuat_oleh varchar(50) NOT NULL DEFAULT '', dibuat_pada datetime NULL DEFAULT NULL,
  PRIMARY KEY (id), UNIQUE KEY uk_bast_pj (id_penjualan), UNIQUE KEY uk_bast_no (no_bast)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP PROCEDURE IF EXISTS top_add_col;

-- 5. Menu baru (hak akses disalin dari menu "induk" di grup yang sama)
--    Warehouse  > Invoice & Faktur Pajak      (dari Part Keluar WO)
--    After Sales> Invoice & Faktur Pajak      (dari Work Order)
--    Marketing  > Invoice & Faktur Pajak      (dari Penjualan Unit)
--    Marketing  > Serah Terima Kendaraan      (dari Penjualan Unit)
INSERT INTO tbl_submenu (nama_submenu, link, icon, id_menu, is_active, urutan)
SELECT x.n, x.l, x.i, s.id_menu, 'Y', 90 FROM (
    SELECT 'Invoice & Faktur Pajak' n, 'InvoiceGudang' l, 'fas fa-file-invoice' i, 'PartKeluarWo' asal UNION ALL
    SELECT 'Invoice & Faktur Pajak', 'InvoiceService', 'fas fa-file-invoice', 'WorkOrder' UNION ALL
    SELECT 'Invoice & Faktur Pajak', 'InvoiceMarketing', 'fas fa-file-invoice', 'PenjualanUnit' UNION ALL
    SELECT 'Serah Terima Kendaraan', 'BastUnit', 'fas fa-key', 'PenjualanUnit'
) x JOIN tbl_submenu s ON s.link = x.asal COLLATE utf8mb4_general_ci
WHERE NOT EXISTS (SELECT 1 FROM tbl_submenu t WHERE t.link = x.l COLLATE utf8mb4_general_ci);

INSERT INTO tbl_akses_submenu (id_level, id_submenu, view_level, add_level, edit_level, delete_level, print_level, upload_level)
SELECT a.id_level, n.id_submenu, a.view_level,
       IF(n.link = 'BastUnit', a.add_level, 'N'), IF(n.link = 'BastUnit', a.edit_level, 'N'), 'N', a.print_level, 'N'
FROM tbl_submenu n
JOIN (SELECT 'InvoiceGudang' l, 'PartKeluarWo' asal UNION ALL SELECT 'InvoiceService', 'WorkOrder' UNION ALL SELECT 'InvoiceMarketing', 'PenjualanUnit' UNION ALL SELECT 'BastUnit', 'PenjualanUnit') m
  ON m.l = n.link COLLATE utf8mb4_general_ci
JOIN tbl_submenu p ON p.link = m.asal COLLATE utf8mb4_general_ci
JOIN tbl_akses_submenu a ON a.id_submenu = p.id_submenu
WHERE NOT EXISTS (SELECT 1 FROM tbl_akses_submenu b WHERE b.id_level = a.id_level AND b.id_submenu = n.id_submenu);

SELECT id_submenu, nama_submenu, link, id_menu FROM tbl_submenu WHERE link IN ('Invoice', 'InvoiceGudang', 'InvoiceService', 'InvoiceMarketing', 'BastUnit');
-- selesai v28
