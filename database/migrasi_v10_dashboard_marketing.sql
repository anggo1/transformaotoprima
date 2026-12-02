-- ============================================================================
--  TOP ERP v10 - Dashboard Marketing (gaya Sinar Express) + target penjualan per sales
--  Jalankan setelah migrasi_v9. Aman dijalankan berulang. (Tabel & menu juga dibuat otomatis
--  saat menu Dashboard Marketing pertama kali dibuka.)
-- ============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_mk_target (
  id int NOT NULL AUTO_INCREMENT, periode char(7) NOT NULL, nama_sales varchar(60) NOT NULL,
  target_unit int NOT NULL DEFAULT 0, target_nilai decimal(16,2) NOT NULL DEFAULT 0,
  diubah_oleh varchar(50) NOT NULL DEFAULT '', diubah_pada datetime NULL DEFAULT NULL,
  PRIMARY KEY (id), UNIQUE KEY uk_mkt (periode, nama_sales)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- menu paling atas di Marketing Sales, hak akses disalin dari List SPK
INSERT INTO tbl_submenu (nama_submenu, link, icon, id_menu, is_active, urutan)
SELECT 'Dashboard Marketing', 'MarketingDashboard', 'fas fa-chart-pie', r.id_menu, 'Y', 0
FROM (SELECT id_menu FROM tbl_submenu WHERE link IN ('ListSpk','PenjualanUnit','Chasis') ORDER BY FIELD(link,'ListSpk','PenjualanUnit','Chasis') LIMIT 1) r
WHERE NOT EXISTS (SELECT 1 FROM tbl_submenu s WHERE s.link = 'MarketingDashboard');

INSERT INTO tbl_akses_submenu (id_level, id_submenu, view_level, add_level, edit_level, delete_level, print_level, upload_level)
SELECT a.id_level, s.id_submenu, a.view_level, a.add_level, a.edit_level, a.delete_level, a.print_level, a.upload_level
FROM tbl_submenu s
JOIN (SELECT id_submenu FROM tbl_submenu WHERE link IN ('ListSpk','PenjualanUnit','Chasis') ORDER BY FIELD(link,'ListSpk','PenjualanUnit','Chasis') LIMIT 1) r
JOIN tbl_akses_submenu a ON a.id_submenu = r.id_submenu
WHERE s.link = 'MarketingDashboard'
  AND NOT EXISTS (SELECT 1 FROM tbl_akses_submenu b WHERE b.id_level = a.id_level AND b.id_submenu = s.id_submenu);

SELECT id_submenu, nama_submenu, link, id_menu, urutan FROM tbl_submenu WHERE link = 'MarketingDashboard';
-- selesai v10
