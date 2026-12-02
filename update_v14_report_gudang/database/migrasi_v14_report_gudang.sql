/* TOP ERP v14 - OPSIONAL: rapikan nama menu report gudang. Aman dijalankan berulang. */
UPDATE tbl_submenu SET nama_submenu = 'List PO' WHERE link = 'ReportWhPo' AND nama_submenu = 'List P O';
UPDATE tbl_submenu SET nama_submenu = 'Report Per Barang' WHERE link = 'ReportWhPerbarang' AND nama_submenu = 'Report Perbarang';
SELECT nama_submenu, link FROM tbl_submenu WHERE link LIKE 'ReportWh%' ORDER BY urutan;
