-- ============================================================================
--  TOP ERP v18 - Menu "Dokumen & Cetak Ulang" di Warehouse Report.
--  Tidak mengubah struktur tabel. Aman dijalankan berulang.
--  Hak akses disalin dari menu "Pengeluaran Barang" (ReportWhKeluar).
-- ============================================================================
SET NAMES utf8mb4;

INSERT INTO `tbl_submenu` (`nama_submenu`, `link`, `icon`, `id_menu`, `is_active`, `urutan`)
SELECT 'Dokumen & Cetak Ulang', 'ReportWhDokumen', 'fas fa-print', r.`id_menu`, 'Y', r.`urutan`
FROM `tbl_submenu` r
WHERE r.`link` = 'ReportWhKeluar'
  AND NOT EXISTS (SELECT 1 FROM (SELECT `link` FROM `tbl_submenu`) s WHERE s.`link` = 'ReportWhDokumen')
LIMIT 1;

INSERT INTO `tbl_akses_submenu` (`id_level`, `id_submenu`, `view_level`, `add_level`, `edit_level`, `delete_level`, `print_level`, `upload_level`)
SELECT r.`id_level`, s.`id_submenu`, r.`view_level`, 'N', 'N', 'N', IF(r.`print_level` = 'Y' OR r.`view_level` = 'Y', 'Y', 'N'), 'N'
FROM `tbl_akses_submenu` r
JOIN `tbl_submenu` ref ON ref.`id_submenu` = r.`id_submenu` AND ref.`link` = 'ReportWhKeluar'
JOIN `tbl_submenu` s ON s.`link` = 'ReportWhDokumen'
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `id_level`, `id_submenu` FROM `tbl_akses_submenu`) a WHERE a.`id_level` = r.`id_level` AND a.`id_submenu` = s.`id_submenu`);

SELECT s.`id_submenu`, s.`nama_submenu`, s.`link`, s.`urutan` FROM `tbl_submenu` s WHERE s.`link` LIKE 'ReportWh%' ORDER BY s.`urutan`;
