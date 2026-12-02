-- ============================================================================
--  TOP ERP v7 - After Sales: tarif XENTRY per jenis bayar, diskon customer,
--  diskon group part, paket service (FSP), data kendaraan (reg. date & km histori)
-- ----------------------------------------------------------------------------
--  Cara pakai : phpMyAdmin > db_transforma_oto_prima > tab SQL > tempel > Go.
--  Aman       : tidak menghapus data, boleh dijalankan berulang.
--  Catatan    : aplikasi juga membuat tabel/kolom ini otomatis saat pertama
--               dibuka (library Diskon::pastikan_skema), file ini untuk server
--               yang ingin migrasi dijalankan manual lebih dulu.
--  Kompatibel : MySQL 5.7 / 8.0, MariaDB 10.3+
-- ============================================================================
SET NAMES utf8mb4;

-- helper kolom: tambah bila belum ada -------------------------------------------
DROP PROCEDURE IF EXISTS top_add_col;
DELIMITER $$
CREATE PROCEDURE top_add_col(IN t VARCHAR(64), IN c VARCHAR(64), IN def TEXT)
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = c) = 0 THEN
    SET @q = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `', c, '` ', def);
    PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
  END IF;
END$$
DELIMITER ;

-- 1. XENTRY Operation Time: tarif per jam Cash (kolom lama `price`), Internal, Warranty, Goodwill
CALL top_add_col('tbl_after_sales_operation_time', 'price_internal', 'decimal(12,0) NOT NULL DEFAULT 0 AFTER `price`');
CALL top_add_col('tbl_after_sales_operation_time', 'price_warranty', 'decimal(12,0) NOT NULL DEFAULT 0 AFTER `price_internal`');
CALL top_add_col('tbl_after_sales_operation_time', 'price_goodwill', 'decimal(12,0) NOT NULL DEFAULT 0 AFTER `price_warranty`');
CALL top_add_col('tbl_after_sales_operation_time', 'updated_at', 'datetime NULL DEFAULT NULL');
SET @q = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_after_sales_operation_time' AND INDEX_NAME = 'idx_ot_code') = 0,
  'ALTER TABLE `tbl_after_sales_operation_time` ADD INDEX `idx_ot_code` (`code`)', 'DO 0');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- 2. Data kendaraan & pilihan diskon per WO
CALL top_add_col('tbl_after_sales', 'reg_date', 'date NULL DEFAULT NULL');
CALL top_add_col('tbl_after_sales', 'last_mileage', 'varchar(25) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_after_sales', 'disc_cus', 'enum(''N'',''Y'') NOT NULL DEFAULT ''N''');
CALL top_add_col('tbl_after_sales', 'disc_grp', 'enum(''N'',''Y'') NOT NULL DEFAULT ''N''');
CALL top_add_col('tbl_af_detail_estimasi_penawaran', 'diskon_sumber', 'varchar(20) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_wh_estimasi_penawaran', 'disc_cus', 'enum(''N'',''Y'') NOT NULL DEFAULT ''N''');
CALL top_add_col('tbl_wh_estimasi_penawaran', 'disc_grp', 'enum(''N'',''Y'') NOT NULL DEFAULT ''N''');
CALL top_add_col('tbl_wh_detail_estimasi_penawaran', 'diskon_sumber', 'varchar(20) NOT NULL DEFAULT ''''');

-- 3. Diskon khusus customer (periode)
CREATE TABLE IF NOT EXISTS `tbl_disc_customer` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode_cus` varchar(15) NOT NULL DEFAULT '',
  `nama_cus` varchar(150) NOT NULL DEFAULT '',
  `berlaku` enum('J','P','JP') NOT NULL DEFAULT 'JP' COMMENT 'J=jasa, P=sparepart, JP=keduanya',
  `disc_jasa` decimal(5,2) NOT NULL DEFAULT 0,
  `disc_part` decimal(5,2) NOT NULL DEFAULT 0,
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `keterangan` varchar(250) NOT NULL DEFAULT '',
  `aktif` enum('Y','N') NOT NULL DEFAULT 'Y',
  `dibuat_oleh` varchar(50) NOT NULL DEFAULT '',
  `dibuat_pada` datetime NULL DEFAULT NULL,
  `diubah_pada` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_dc_cus` (`kode_cus`),
  KEY `idx_dc_periode` (`tgl_mulai`, `tgl_selesai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Group diskon part (Pengaturan Gudang)
CREATE TABLE IF NOT EXISTS `tbl_wh_disc_group` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL DEFAULT '',
  `diskon` decimal(5,2) NOT NULL DEFAULT 0,
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `keterangan` varchar(250) NOT NULL DEFAULT '',
  `aktif` enum('Y','N') NOT NULL DEFAULT 'Y',
  `dibuat_oleh` varchar(50) NOT NULL DEFAULT '',
  `dibuat_pada` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_dg_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `tbl_wh_disc_group_item` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_group` int NOT NULL,
  `no_part` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_dgi` (`id_group`, `no_part`),
  KEY `idx_dgi_part` (`no_part`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Paket service / Free Service Program (shortcut jasa + part)
CREATE TABLE IF NOT EXISTS `tbl_af_paket` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL DEFAULT '',
  `keterangan` varchar(250) NOT NULL DEFAULT '',
  `aktif` enum('Y','N') NOT NULL DEFAULT 'Y',
  `dibuat_oleh` varchar(50) NOT NULL DEFAULT '',
  `dibuat_pada` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pk_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `tbl_af_paket_item` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_paket` int NOT NULL,
  `jenis` enum('S','P') NOT NULL DEFAULT 'S' COMMENT 'S=jasa (operation code), P=part',
  `kode` varchar(50) NOT NULL,
  `nama` varchar(150) NOT NULL DEFAULT '',
  `qty` decimal(8,2) NOT NULL DEFAULT 1,
  `urut` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pki_paket` (`id_paket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 6. Menu After Sales (id_menu 66): Diskon Customer & Paket Service; hak akses disalin dari menu Operation Time
INSERT INTO `tbl_submenu` (`nama_submenu`, `link`, `icon`, `id_menu`, `is_active`, `urutan`)
SELECT * FROM (
    SELECT 'Diskon Customer' AS n, 'DiskonCustomer' AS l, 'fas fa-percent' AS i, 66 AS m, 'Y' AS a, 10 AS u UNION ALL
    SELECT 'Paket Service (FSP)', 'PaketService', 'fas fa-box-open', 66, 'Y', 11
) x
WHERE NOT EXISTS (SELECT 1 FROM `tbl_submenu` s WHERE s.`link` = x.l);

INSERT INTO `tbl_akses_submenu` (`id_level`, `id_submenu`, `view_level`, `add_level`, `edit_level`, `delete_level`, `print_level`, `upload_level`)
SELECT r.`id_level`, s.`id_submenu`, r.`view_level`, r.`add_level`, r.`edit_level`, r.`delete_level`, r.`print_level`, r.`upload_level`
FROM `tbl_akses_submenu` r
JOIN `tbl_submenu` ref ON ref.`id_submenu` = r.`id_submenu` AND ref.`link` = 'OperationTime'
JOIN `tbl_submenu` s ON s.`link` IN ('DiskonCustomer', 'PaketService')
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `id_level`, `id_submenu` FROM `tbl_akses_submenu`) a WHERE a.`id_level` = r.`id_level` AND a.`id_submenu` = s.`id_submenu`);

-- 7. Data lama: tarif Internal/Warranty/Goodwill awal = tarif Cash (silakan ubah lewat impor Excel)
UPDATE `tbl_after_sales_operation_time` SET `price_internal` = `price` WHERE `price_internal` = 0;
UPDATE `tbl_after_sales_operation_time` SET `price_warranty` = `price` WHERE `price_warranty` = 0;
UPDATE `tbl_after_sales_operation_time` SET `price_goodwill` = `price` WHERE `price_goodwill` = 0;

-- 8. Konsistensi nilai estimasi lama: total = harga net x qty
UPDATE `tbl_af_detail_estimasi_penawaran` SET `total_harga` = ROUND(`harga_net` * `jumlah`), `total_diskon` = ROUND((`harga` - `harga_net`) * `jumlah`)
WHERE `harga_net` > 0 AND `total_harga` <> ROUND(`harga_net` * `jumlah`);


-- 9. Ikon submenu sesuai fungsinya (Font Awesome 5.5 yang terpasang)
UPDATE `tbl_submenu` SET `icon` = CASE `link` WHEN 'aplikasi' THEN 'fas fa-building' WHEN 'user' THEN 'fas fa-user-cog' WHEN 'userlevel' THEN 'fas fa-user-shield' WHEN 'menu' THEN 'fas fa-bars' WHEN 'submenu' THEN 'fas fa-stream' WHEN 'PengaturanDashboard' THEN 'fas fa-th-large' WHEN 'PanduanSistem' THEN 'fas fa-project-diagram' WHEN 'satuan' THEN 'fas fa-ruler' WHEN 'kategori' THEN 'fas fa-layer-group' WHEN 'barang' THEN 'fas fa-box' WHEN 'penjualan' THEN 'fas fa-money-check-alt' WHEN 'pembelian' THEN 'fas fa-shopping-cart' WHEN 'Chasis' THEN 'fas fa-truck' WHEN 'ChasisRetail' THEN 'fas fa-store' WHEN 'ListSpk' THEN 'fas fa-file-contract' WHEN 'Display' THEN 'fas fa-tv' WHEN 'Body' THEN 'fas fa-bus' WHEN 'Bast' THEN 'fas fa-file-signature' WHEN 'BusMasuk' THEN 'fas fa-sign-in-alt' WHEN 'BusPk' THEN 'fas fa-edit' WHEN 'ProsesPk' THEN 'fas fa-sync-alt' WHEN 'BusKeluar' THEN 'fas fa-sign-out-alt' WHEN 'ListPartEstimasi' THEN 'fas fa-tasks' WHEN 'Settingbr' THEN 'fas fa-sliders-h' WHEN 'PanduanGudang' THEN 'fas fa-question-circle' WHEN 'Sparepart' THEN 'fas fa-boxes' WHEN 'ImportBarang' THEN 'fas fa-file-import' WHEN 'LabelBarang' THEN 'fas fa-qrcode' WHEN 'LabelBarang/scan' THEN 'fas fa-barcode' WHEN 'UpdateHpart' THEN 'fas fa-tags' WHEN 'PurchaseOrder' THEN 'fas fa-file-invoice' WHEN 'PartOrder' THEN 'fas fa-cart-plus' WHEN 'EstimasiPenawaran' THEN 'fas fa-file-signature' WHEN 'PoMasuk' THEN 'fas fa-inbox' WHEN 'Part_masuk_po' THEN 'fas fa-dolly-flatbed' WHEN 'Part_masuk_npo' THEN 'fas fa-truck-loading' WHEN 'OpnameStok' THEN 'fas fa-clipboard-check' WHEN 'Part_keluar' THEN 'fas fa-dolly' WHEN 'PartKeluarWo' THEN 'fas fa-wrench' WHEN 'PartKeluarPo' THEN 'fas fa-shipping-fast' WHEN 'SuratJalan' THEN 'fas fa-file-alt' WHEN 'StokOpname' THEN 'fas fa-tasks' WHEN 'Settingwh' THEN 'fas fa-cogs' WHEN 'ReportDataSelesai' THEN 'fas fa-newspaper' WHEN 'ReportBrSpkPertanggal' THEN 'fas fa-calendar-alt' WHEN 'PanduanAkuntansi' THEN 'fas fa-question-circle' WHEN 'Account' THEN 'fas fa-list-ol' WHEN 'Saldo' THEN 'fas fa-coins' WHEN 'jurnal' THEN 'fas fa-pen-square' WHEN 'KasBank' THEN 'fas fa-wallet' WHEN 'Piutang' THEN 'fas fa-file-invoice-dollar' WHEN 'Hutang' THEN 'fas fa-file-invoice' WHEN 'AsetTetap' THEN 'fas fa-building' WHEN 'Anggaran' THEN 'fas fa-bullseye' WHEN 'Pajak' THEN 'fas fa-receipt' WHEN 'PeriodeAkuntansi' THEN 'fas fa-lock' WHEN 'SettingAcc' THEN 'fas fa-sitemap' WHEN 'LaporanGudang' THEN 'fas fa-chart-area' WHEN 'LaporanGudang/kartu_stok' THEN 'fas fa-id-card-alt' WHEN 'LaporanGudang/mutasi' THEN 'fas fa-exchange-alt' WHEN 'LaporanGudang/stok_minimum' THEN 'fas fa-exclamation-triangle' WHEN 'ReportWhNilaiStok' THEN 'fas fa-coins' WHEN 'LaporanGudang/outstanding' THEN 'fas fa-clipboard-list' WHEN 'LaporanGudang/cek_data' THEN 'fas fa-stethoscope' WHEN 'LaporanGudang/harga_rata' THEN 'fas fa-balance-scale' WHEN 'LaporanGudang/kenaikan_harga' THEN 'fas fa-chart-line' WHEN 'ReportWhPo' THEN 'fas fa-file-invoice' WHEN 'ReportWhPoMasuk' THEN 'fas fa-inbox' WHEN 'ReportWhPartorder' THEN 'fas fa-cart-arrow-down' WHEN 'ReportWhPenawaran' THEN 'fas fa-file-signature' WHEN 'ReportWhPerbarang' THEN 'fas fa-box' WHEN 'ReportWhPerkategori' THEN 'fas fa-layer-group' WHEN 'ReportWhMasuk' THEN 'fas fa-dolly-flatbed' WHEN 'ReportWhKeluar' THEN 'fas fa-dolly' WHEN 'ReportWhReturn' THEN 'fas fa-undo-alt' WHEN 'ReportOpname' THEN 'fas fa-clipboard-check' WHEN 'ReportWhMasukPerbarang' THEN 'fas fa-sign-in-alt' WHEN 'ReportWhPartpk' THEN 'fas fa-puzzle-piece' WHEN 'LaporanKeuangan' THEN 'fas fa-folder-open' WHEN 'LaporanKeuangan/neraca_saldo' THEN 'fas fa-balance-scale' WHEN 'LaporanKeuangan/neraca' THEN 'fas fa-balance-scale' WHEN 'LaporanKeuangan/laba_rugi' THEN 'fas fa-chart-line' WHEN 'LaporanKeuangan/arus_kas' THEN 'fas fa-money-bill-wave' WHEN 'LaporanKeuangan/umur_piutang' THEN 'fas fa-hourglass-half' WHEN 'LaporanKeuangan/pajak_tahunan' THEN 'fas fa-receipt' WHEN 'LaporanKeuangan/rekon_fiskal' THEN 'fas fa-calculator' WHEN 'LaporanKeuangan/buku_besar' THEN 'fas fa-book' WHEN 'LaporanKeuangan/rasio' THEN 'fas fa-tachometer-alt' WHEN 'LaporanKeuangan/paket' THEN 'fas fa-book-open' WHEN 'LaporanKeuangan/kartu_piutang' THEN 'fas fa-address-card' WHEN 'LaporanKeuangan/cek_data' THEN 'fas fa-stethoscope' WHEN 'ReportAccOpname' THEN 'fas fa-clipboard-check' WHEN 'ServiceAppointment' THEN 'fas fa-calendar-check' WHEN 'PreOrder' THEN 'fas fa-clipboard-list' WHEN 'EstimasiPenawaranService' THEN 'fas fa-file-invoice-dollar' WHEN 'PartRequest' THEN 'fas fa-hand-holding' WHEN 'WorkOrder' THEN 'fas fa-wrench' WHEN 'Customer' THEN 'fas fa-address-book' WHEN 'OperationTime' THEN 'fas fa-stopwatch' WHEN 'DiskonCustomer' THEN 'fas fa-percent' WHEN 'PaketService' THEN 'fas fa-box-open' WHEN 'ReportService' THEN 'fas fa-chart-bar' WHEN 'WoService' THEN 'fas fa-clipboard-check' WHEN 'PartOrderServiceReport' THEN 'fas fa-boxes' WHEN 'LaporanHR' THEN 'fas fa-chart-pie' WHEN 'Pegawai' THEN 'fas fa-id-badge' WHEN 'Cuti' THEN 'fas fa-plane-departure' WHEN 'Mesin_absen' THEN 'fas fa-fingerprint' WHEN 'SettingHrd' THEN 'fas fa-sliders-h' ELSE `icon` END WHERE `link` IN ('aplikasi','user','userlevel','menu','submenu','PengaturanDashboard','PanduanSistem','satuan','kategori','barang','penjualan','pembelian','Chasis','ChasisRetail','ListSpk','Display','Body','Bast','BusMasuk','BusPk','ProsesPk','BusKeluar','ListPartEstimasi','Settingbr','PanduanGudang','Sparepart','ImportBarang','LabelBarang','LabelBarang/scan','UpdateHpart','PurchaseOrder','PartOrder','EstimasiPenawaran','PoMasuk','Part_masuk_po','Part_masuk_npo','OpnameStok','Part_keluar','PartKeluarWo','PartKeluarPo','SuratJalan','StokOpname','Settingwh','ReportDataSelesai','ReportBrSpkPertanggal','PanduanAkuntansi','Account','Saldo','jurnal','KasBank','Piutang','Hutang','AsetTetap','Anggaran','Pajak','PeriodeAkuntansi','SettingAcc','LaporanGudang','LaporanGudang/kartu_stok','LaporanGudang/mutasi','LaporanGudang/stok_minimum','ReportWhNilaiStok','LaporanGudang/outstanding','LaporanGudang/cek_data','LaporanGudang/harga_rata','LaporanGudang/kenaikan_harga','ReportWhPo','ReportWhPoMasuk','ReportWhPartorder','ReportWhPenawaran','ReportWhPerbarang','ReportWhPerkategori','ReportWhMasuk','ReportWhKeluar','ReportWhReturn','ReportOpname','ReportWhMasukPerbarang','ReportWhPartpk','LaporanKeuangan','LaporanKeuangan/neraca_saldo','LaporanKeuangan/neraca','LaporanKeuangan/laba_rugi','LaporanKeuangan/arus_kas','LaporanKeuangan/umur_piutang','LaporanKeuangan/pajak_tahunan','LaporanKeuangan/rekon_fiskal','LaporanKeuangan/buku_besar','LaporanKeuangan/rasio','LaporanKeuangan/paket','LaporanKeuangan/kartu_piutang','LaporanKeuangan/cek_data','ReportAccOpname','ServiceAppointment','PreOrder','EstimasiPenawaranService','PartRequest','WorkOrder','Customer','OperationTime','DiskonCustomer','PaketService','ReportService','WoService','PartOrderServiceReport','LaporanHR','Pegawai','Cuti','Mesin_absen','SettingHrd');
UPDATE `tbl_submenu` SET `icon` = 'fas fa-calendar-check' WHERE `link` = 'ServiceAppointment';
UPDATE `tbl_menu` SET `icon` = CASE `id_menu` WHEN 66 THEN 'fas fa-wrench' WHEN 67 THEN 'fas fa-chart-bar' WHEN 57 THEN 'fas fa-warehouse' WHEN 63 THEN 'fas fa-chart-pie' WHEN 61 THEN 'fas fa-clipboard-list' WHEN 65 THEN 'fas fa-file-invoice-dollar' WHEN 2 THEN 'fas fa-cogs' WHEN 68 THEN 'fas fa-users' ELSE `icon` END WHERE `id_menu` IN (66,67,57,63,61,65,2,68);

DROP PROCEDURE IF EXISTS top_add_col;

-- cek hasil
SELECT `id_submenu`, `nama_submenu`, `link` FROM `tbl_submenu` WHERE `link` IN ('DiskonCustomer', 'PaketService');
-- selesai v7
