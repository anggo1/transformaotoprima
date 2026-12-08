-- ============================================================================
--  TOP ERP v27 - Accounting > Invoice & Penagihan
--  Invoice dari DO PO / DO Non PO (Gudang), Work Order selesai (After Sales) dan
--  Penjualan Unit (Marketing). Invoice = faktur Piutang Usaha (tbl_acc_faktur).
--  Jalankan setelah backup. Aman dijalankan berulang.
-- ============================================================================
SET NAMES utf8mb4;

-- hubungan invoice <-> dokumen sumber (cegah satu DO / WO ditagih dua kali)
CREATE TABLE IF NOT EXISTS tbl_acc_invoice_sumber (
  id int NOT NULL AUTO_INCREMENT,
  id_faktur int NOT NULL,
  sumber varchar(5) NOT NULL COMMENT 'KPO=DO PO, KU=DO Non PO, WO=Work Order, UNIT=Penjualan unit',
  no_dok varchar(60) NOT NULL,
  kode_cus varchar(30) NOT NULL DEFAULT '',
  nilai decimal(18,2) NOT NULL DEFAULT 0,
  dibuat_pada datetime NULL DEFAULT NULL,
  PRIMARY KEY (id), KEY idx_is_faktur (id_faktur), KEY idx_is_dok (sumber, no_dok)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- penjualan unit yang sudah diposting sebelumnya ikut tercatat sebagai sumber invoice
SET @q = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_mk_penjualan') = 1,
  'INSERT INTO tbl_acc_invoice_sumber (id_faktur, sumber, no_dok, kode_cus, dibuat_pada) SELECT p.id_faktur, ''UNIT'', p.no_spk, p.kode_cus, NOW() FROM tbl_mk_penjualan p WHERE p.id_faktur IS NOT NULL AND p.id_faktur > 0 AND NOT EXISTS (SELECT 1 FROM tbl_acc_invoice_sumber s WHERE s.id_faktur = p.id_faktur AND s.sumber = ''UNIT'')',
  'DO 0');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- pengaturan default (bisa diubah di menu Invoice > Pengaturan)
INSERT IGNORE INTO tbl_acc_setting (kunci, nilai) VALUES
('inv_top_hari', '30'),
('inv_principal', 'PT Daimler Commercial Vehicles Indonesia'),
('inv_mulai', DATE_FORMAT(CURDATE(), '%Y-%m-01')),
('inv_ttd_jabatan', 'Finance & Accounting');

-- menu Invoice di grup Accounting (sebelum Piutang Usaha), hak akses disalin dari Piutang Usaha
INSERT INTO tbl_submenu (nama_submenu, link, icon, id_menu, is_active, urutan)
SELECT 'Invoice & Penagihan', 'Invoice', 'fas fa-file-invoice-dollar', s.id_menu, 'Y', GREATEST(s.urutan - 1, 0)
FROM tbl_submenu s WHERE s.link = 'Piutang'
  AND NOT EXISTS (SELECT 1 FROM tbl_submenu x WHERE x.link = 'Invoice')
LIMIT 1;

INSERT INTO tbl_akses_submenu (id_level, id_submenu, view_level, add_level, edit_level, delete_level, print_level, upload_level)
SELECT a.id_level, n.id_submenu, a.view_level, a.add_level, a.edit_level, a.delete_level, a.print_level, a.upload_level
FROM tbl_submenu n
JOIN tbl_submenu p ON p.link = 'Piutang'
JOIN tbl_akses_submenu a ON a.id_submenu = p.id_submenu
WHERE n.link = 'Invoice'
  AND NOT EXISTS (SELECT 1 FROM tbl_akses_submenu b WHERE b.id_level = a.id_level AND b.id_submenu = n.id_submenu);

SELECT id_submenu, nama_submenu, link, id_menu, urutan FROM tbl_submenu WHERE link IN ('Invoice', 'Piutang');
-- selesai v27
