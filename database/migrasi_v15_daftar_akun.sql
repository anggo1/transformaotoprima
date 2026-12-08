-- ============================================================================
--  TOP ERP v15 - Ganti Daftar Akun (Chart of Accounts) dengan DAFTAR_AKUN_TOP.xlsx
--  186 akun format Accurate (xx.xx.xx). Aman dijalankan ulang.
--
--  Yang dilakukan:
--   1. Cadangan: tbl_acc_akun & tbl_acc_setting disalin ke *_bak_v15
--   2. Akun lama yang TIDAK pernah dipakai transaksi -> dihapus
--      Akun lama yang MASIH dipakai (jurnal, saldo awal, kas/bank, faktur, aset,
--      anggaran, pajak, customer/supplier) -> dinonaktifkan (tidak muncul di pilihan,
--      riwayat & laporan lama tetap terbaca)
--   3. 186 akun baru dimasukkan (tipe Accurate dipetakan ke tipe akun sistem)
--   4. Pengaturan akun otomatis (piutang, hutang, PPN, PPh, aset, penjualan unit,
--      stock opname) diarahkan ke kode akun baru
--   5. Kolom yang terlalu pendek untuk kode/nama akun baru dilebarkan
--   6. Tabel tbl_acc_peta_akun_v15 berisi usulan akun lama -> akun baru
--      (dipakai migrasi_v15b untuk memindahkan transaksi lama ke akun baru)
-- ============================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;
SET @OLD_SQL_MODE15 = @@SQL_MODE;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- 1. CADANGAN ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_acc_akun_bak_v15` AS SELECT * FROM `tbl_acc_akun`;
CREATE TABLE IF NOT EXISTS `tbl_acc_setting_bak_v15` AS SELECT * FROM `tbl_acc_setting`;

-- daftar akun baru --------------------------------------------------------------
DROP TEMPORARY TABLE IF EXISTS `tmp_coa_baru`;
CREATE TEMPORARY TABLE `tmp_coa_baru` (
  `k` varchar(25) NOT NULL, `n` varchar(100) NOT NULL, `t` varchar(20) NOT NULL, `s` char(1) NOT NULL, `ket` varchar(255) NOT NULL,
  PRIMARY KEY (`k`)
) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tmp_coa_baru` (`k`, `n`, `t`, `s`, `ket`) VALUES
('10.01.00', 'Kas Besar', 'KAS_BANK', 'D', ''),
('10.02.01', 'Kas Kecil Cibitung', 'KAS_BANK', 'D', ''),
('10.02.02', 'Kas Kecil Surabaya', 'KAS_BANK', 'D', ''),
('10.02.03', 'Kas Kecil Pusat', 'KAS_BANK', 'D', ''),
('10.02.04', 'Kas Kecil Surabaya via Bank', 'KAS_BANK', 'D', ''),
('10.02.05', 'Kas Kecil Surabaya II', 'KAS_BANK', 'D', ''),
('10.03.01', 'BCA 065-877-5777', 'KAS_BANK', 'D', ''),
('10.03.02', 'MANDIRI -', 'KAS_BANK', 'D', ''),
('10.03.03', 'BRI - 32001001502302', 'KAS_BANK', 'D', ''),
('10.03.04', 'BRI - 32001001271561', 'KAS_BANK', 'D', ''),
('10.03.05', 'DANAMON - 8800202395', 'KAS_BANK', 'D', ''),
('10.03.06', 'DANAMON - 8800202635', 'KAS_BANK', 'D', ''),
('10.03.07', 'DANAMON - 8800202965', 'KAS_BANK', 'D', ''),
('10.04.00', 'Deposito', 'KAS_BANK', 'D', ''),
('10.05.00', 'Bank Garansi', 'KAS_BANK', 'D', ''),
('10.06.00', 'KMK - BRI', 'KAS_BANK', 'D', ''),
('10.07.01', 'Ayat Silang Kas - Bank', 'ASET_LANCAR', 'D', ''),
('10.07.02', 'Ayat Silang Bank - Bank', 'ASET_LANCAR', 'D', ''),
('10.07.03', 'Ayat Silang Bank - Kas', 'ASET_LANCAR', 'D', ''),
('10.07.04', 'Ayat Silang Kas - Kas', 'ASET_LANCAR', 'D', ''),
('10.08.02', 'Piutang Sparepart', 'PIUTANG', 'D', ''),
('10.08.03', 'Piutang Seat ( Bangku)', 'PIUTANG', 'D', ''),
('10.08.06', 'Piutang Service', 'PIUTANG', 'D', ''),
('10.08.07', 'Piutang Sparepart Servis', 'PIUTANG', 'D', ''),
('10.08.08', 'Piutang Ac', 'PIUTANG', 'D', ''),
('10.08.11', 'Piutang Bus - Chasis', 'PIUTANG', 'D', ''),
('10.08.12', 'Piutang Bus - Ac', 'PIUTANG', 'D', ''),
('10.08.13', 'Piutang Bus - Seat (Bangku)', 'PIUTANG', 'D', ''),
('10.08.21', 'Piutang Truck - Chasis', 'PIUTANG', 'D', ''),
('10.08.22', 'Piutang Truck - Head Truck', 'PIUTANG', 'D', ''),
('10.08.23', 'Piutang Truck - Head Truck - Trail', 'PIUTANG', 'D', ''),
('10.08.31', 'Piutang Karoseri Bus', 'PIUTANG', 'D', ''),
('10.08.32', 'Piutang Karoseri Truck', 'PIUTANG', 'D', ''),
('10.08.33', 'Piutang Karoseri Truck - Head Truck', 'PIUTANG', 'D', ''),
('10.08.34', 'Piutang Karoseri Truck - Head Truck - Trail', 'PIUTANG', 'D', ''),
('10.08.52', 'Piutang Waranty', 'PIUTANG', 'D', ''),
('10.08.98', 'Piutang Karyawan', 'PIUTANG', 'D', ''),
('10.08.99', 'Piutang Lainnya', 'PIUTANG', 'D', ''),
('10.09.01', 'Persediaan Chasis/Unit', 'PERSEDIAAN', 'D', ''),
('10.09.02', 'Persediaan Sparepart', 'PERSEDIAAN', 'D', ''),
('10.09.03', 'Persediaan Bangku', 'PERSEDIAAN', 'D', ''),
('10.09.04', 'Persediaan Karoseri', 'PERSEDIAAN', 'D', ''),
('10.09.05', 'Persediaan Lainnya', 'PERSEDIAAN', 'D', ''),
('10.09.06', 'Persediaan Dalam Perjalanan', 'PERSEDIAAN', 'D', ''),
('10.09.07', 'Persediaan AC', 'PERSEDIAAN', 'D', ''),
('10.10.01', 'Uang Muka PPh 21', 'ASET_LANCAR', 'D', ''),
('10.10.02', 'Uang Muka PPh 22', 'ASET_LANCAR', 'D', ''),
('10.10.03', 'Uang Muka PPh 23', 'ASET_LANCAR', 'D', ''),
('10.10.04', 'Uang Muka PPh 25', 'ASET_LANCAR', 'D', ''),
('10.10.05', 'Uang Muka PPn', 'ASET_LANCAR', 'D', ''),
('10.10.10', 'Uang Muka Pembelian Chasis/unit', 'PIUTANG', 'D', ''),
('10.10.11', 'Uang Muka Pembelian Karoseri', 'PIUTANG', 'D', ''),
('10.10.12', 'Uang Muka Biaya', 'PIUTANG', 'D', ''),
('10.20.00', 'Uang Muka Gedung ( Bangunan )', 'PIUTANG', 'D', ''),
('11.11.01', 'Tanah', 'ASET_TETAP', 'D', ''),
('11.11.02', 'Bangunan', 'ASET_TETAP', 'D', ''),
('11.11.03', 'Inventaris Kantor', 'ASET_TETAP', 'D', ''),
('11.11.04', 'Kendaraan', 'ASET_TETAP', 'D', ''),
('22.11.01', 'Akum Peny Tanah', 'AKUM_SUSUT', 'K', ''),
('22.11.02', 'Akum Peny Bangunan', 'AKUM_SUSUT', 'K', ''),
('22.11.03', 'Akum Peny Inventaris', 'AKUM_SUSUT', 'K', ''),
('22.11.04', 'Akum Peny Kendaraan', 'AKUM_SUSUT', 'K', ''),
('40.01.00', 'Hut. Bank BCA', 'LIAB_PANJANG', 'K', ''),
('40.02.00', 'Hutang Dagang', 'HUTANG', 'K', ''),
('40.02.01', 'Hutang Dagang Chasis/Unit', 'HUTANG', 'K', ''),
('40.02.02', 'Hutang Dagang Sparepart', 'HUTANG', 'K', ''),
('40.02.03', 'Hutang Dagang Seat ( Bangku )+Accesoris', 'HUTANG', 'K', ''),
('40.02.04', 'Hutang Dagang Karoseri', 'HUTANG', 'K', ''),
('40.02.05', 'Hutang Dagang AC', 'HUTANG', 'K', ''),
('40.02.06', 'Hutang Dagang Waranty', 'HUTANG', 'K', ''),
('40.02.07', 'Hutang BBn', 'HUTANG', 'K', ''),
('40.02.08', 'Hutang Titipan', 'HUTANG', 'K', ''),
('40.02.99', 'Hutang Dagang Lainnya', 'HUTANG', 'K', ''),
('40.03.00', 'Hutang Biaya', 'HUTANG', 'K', ''),
('40.03.01', 'Hutang gaji Karyawan', 'LIAB_PENDEK', 'K', ''),
('40.03.02', 'Hutang B.Kryawan', 'LIAB_PENDEK', 'K', ''),
('40.03.03', 'Hutang Konsultan', 'LIAB_PENDEK', 'K', ''),
('40.03.04', 'Hutang Biaya ATK', 'LIAB_PENDEK', 'K', ''),
('40.03.05', 'Hutang Biaya Pemeliharaan', 'LIAB_PENDEK', 'K', ''),
('40.03.06', 'Hutang Biaya Karyawan', 'LIAB_PENDEK', 'K', ''),
('40.03.07', 'Hutang Biaya BPJS Ketenagakerja', 'LIAB_PENDEK', 'K', ''),
('40.03.08', 'Hutang Biaya BPJS Kesehatan', 'LIAB_PENDEK', 'K', ''),
('40.03.09', 'Hutang Listrik & Air (Ibu Hani )', 'LIAB_PENDEK', 'K', ''),
('40.03.10', 'Hutang Biaya Jamsostek', 'LIAB_PENDEK', 'K', ''),
('40.05.01', 'Hutang Pajak PPh 21', 'LIAB_PENDEK', 'K', ''),
('40.05.02', 'Hutang Pajak PPh 25', 'LIAB_PENDEK', 'K', ''),
('40.05.03', 'Hutang Pajak PPh 23', 'LIAB_PENDEK', 'K', ''),
('40.05.04', 'Hutang Pajak PPh 4 (2)', 'LIAB_PENDEK', 'K', ''),
('40.05.05', 'Hutang PPn', 'LIAB_PENDEK', 'K', ''),
('40.05.06', 'Hutang Pajak PPh 29', 'LIAB_PENDEK', 'K', ''),
('40.06.00', 'Hutang Direksi', 'LIAB_PENDEK', 'K', ''),
('40.07.01', 'Pend Diterima Di muka Chasis/Unit', 'HUTANG', 'K', ''),
('40.07.02', 'Pend Diterima Di muka Sparepart', 'HUTANG', 'K', ''),
('40.07.03', 'Pend Diterima Di muka Seat (Bangku)', 'HUTANG', 'K', ''),
('40.07.04', 'Pend Diterima Di muka Karoseri', 'HUTANG', 'K', ''),
('40.07.05', 'Pend Diterima Di muka Waranti', 'HUTANG', 'K', ''),
('40.07.06', 'Pend Diterima Di muka Service', 'HUTANG', 'K', ''),
('40.06.99', 'Hutang Lainnya', 'LIAB_PENDEK', 'K', ''),
('45.01.00', 'Modal', 'EKUITAS', 'K', ''),
('45.02.00', 'Saldo Laba Tahun Lalu', 'EKUITAS', 'K', ''),
('50.00.01', 'Penjualan Chasis/Unit', 'PENDAPATAN', 'K', ''),
('50.00.02', 'Penjualan Sparepart', 'PENDAPATAN', 'K', ''),
('50.00.03', 'Penjualan Karoseri', 'PENDAPATAN', 'K', ''),
('50.00.04', 'Penjualan Waranty', 'PENDAPATAN', 'K', ''),
('50.00.99', 'Penjualan Lain Lain', 'PENDAPATAN', 'K', ''),
('50.01.01', 'Penjualan Bus - Chasis', 'PENDAPATAN', 'K', ''),
('50.01.02', 'Penjualan Bus - Ac', 'PENDAPATAN', 'K', ''),
('50.01.03', 'Penjualan Bus - Seat (Bangku)', 'PENDAPATAN', 'K', ''),
('50.02.01', 'Penjualan Truck - Chasis', 'PENDAPATAN', 'K', ''),
('50.03.01', 'Penjualan Karoseri Bus', 'PENDAPATAN', 'K', ''),
('50.03.02', 'Penjualan Karoseri Truck', 'PENDAPATAN', 'K', ''),
('60.01.01', 'Pembelian Chasis/Unit', 'HPP', 'D', ''),
('60.01.02', 'Pembelian Karoseri', 'HPP', 'D', ''),
('60.01.03', 'Pembelian Ac', 'HPP', 'D', ''),
('60.01.04', 'Pembelian Bangku ( Seat )', 'HPP', 'D', ''),
('60.02.00', 'CashBack', 'HPP', 'D', ''),
('60.03.00', 'Pembelian Sparepart', 'HPP', 'D', ''),
('60.04.00', 'Pembelian Waranty', 'HPP', 'D', ''),
('60.05.01', 'Retur Pembelian', 'HPP', 'D', ''),
('60.05.02', 'Retur Penjualan', 'PENDAPATAN', 'K', ''),
('60.06.00', 'Pembelian Lain Lain', 'HPP', 'D', ''),
('65.01.00', 'HPP Chasis/Unit', 'HPP', 'D', ''),
('65.02.00', 'HPP Sparepart', 'HPP', 'D', ''),
('65.03.00', 'HPP Karoseri', 'HPP', 'D', ''),
('65.04.00', 'HPP Ac', 'HPP', 'D', ''),
('65.05.00', 'HPP Bangku & Acc', 'HPP', 'D', ''),
('65.06.00', 'HPP Lain-lain', 'HPP', 'D', ''),
('70.01.01', 'B. Gaji Karyawan Pusat', 'BEBAN', 'D', ''),
('70.01.02', 'B. Gaji Karyawan Cabang', 'BEBAN', 'D', ''),
('70.01.03', 'B. THR Pusat', 'BEBAN', 'D', ''),
('70.01.04', 'B. THR cabang & Intensif', 'BEBAN', 'D', ''),
('70.01.05', 'B. Tunjangan PPh 21', 'BEBAN', 'D', ''),
('70.01.06', 'B. Pengobatan', 'BEBAN', 'D', ''),
('70.01.07', 'B. Jamsostek', 'BEBAN', 'D', ''),
('70.01.08', 'B. BPJS Karyawan', 'BEBAN', 'D', ''),
('70.01.09', 'B. Trainning & Psikotes', 'BEBAN', 'D', ''),
('70.01.10', 'B. Seragam karyawan', 'BEBAN', 'D', ''),
('70.01.11', 'B. Honor Karyawan Tidak Tetap / Percobaan', 'BEBAN', 'D', ''),
('70.02.01', 'B. Kantor', 'BEBAN', 'D', ''),
('70.02.02', 'B. ATK', 'BEBAN', 'D', ''),
('70.02.03', 'B. Percetakan & Foto Copy', 'BEBAN', 'D', ''),
('70.02.04', 'B. Listrik & Air', 'BEBAN', 'D', ''),
('70.02.05', 'B. Telp & Internet', 'BEBAN', 'D', ''),
('70.02.06', 'B. Bensin , Tol & Parkir', 'BEBAN', 'D', ''),
('70.02.07', 'B. Perjalanan Dinas', 'BEBAN', 'D', ''),
('70.02.08', 'B. Rapat & Konsumsi', 'BEBAN', 'D', ''),
('70.02.09', 'B. Pengiriman Surat', 'BEBAN', 'D', ''),
('70.02.10', 'B. Transport Kantor', 'BEBAN', 'D', ''),
('70.02.11', 'B. Iklan & Pemasaran', 'BEBAN', 'D', ''),
('70.02.15', 'B. Sumbangan', 'BEBAN', 'D', ''),
('70.07.00', 'B. Pemeliharaan', 'BEBAN', 'D', ''),
('70.08.01', 'B. Pengiriman Karoseri', 'BEBAN', 'D', ''),
('70.08.02', 'B. Pengiriman Chasis', 'BEBAN', 'D', ''),
('70.08.03', 'B. Pengiriman Sparepart', 'BEBAN', 'D', ''),
('70.08.04', 'B. Pengiriman Waranty', 'BEBAN', 'D', ''),
('70.09.01', 'B. Penjualan Chasis/Unit', 'BEBAN', 'D', ''),
('70.09.02', 'B. Penjualan Sparepart', 'BEBAN', 'D', ''),
('70.09.03', 'B. Penjualan Karoseri', 'BEBAN', 'D', ''),
('70.09.04', 'B. Penjualan Waranty', 'BEBAN', 'D', ''),
('70.09.05', 'B. Penjualan Operasional', 'BEBAN', 'D', ''),
('70.09.06', 'B. Surat -Surat Kendaraan ( BBN )', 'BEBAN', 'D', ''),
('70.10.01', 'B. Sewa Bangunan', 'BEBAN', 'D', ''),
('70.10.02', 'B. PPh Psl 4 (2)', 'BEBAN', 'D', ''),
('70.10.03', 'B. Sewa Software', 'BEBAN', 'D', ''),
('70.10.04', 'B. PPh', 'PAJAK_PENGHASILAN', 'D', 'Beban PPh Badan (tipe Accurate: EXPS)'),
('70.11.00', 'B. Sewa Kendaraan', 'BEBAN', 'D', ''),
('70.12.00', 'B. Konsultan', 'BEBAN', 'D', ''),
('70.13.01', 'B. Penyusutan Bangunan', 'BEBAN', 'D', ''),
('70.13.02', 'B. Penyusutan Inventaris', 'BEBAN', 'D', ''),
('70.13.03', 'B. Penyusutan Kendaraan', 'BEBAN', 'D', ''),
('70.15.00', 'B. Adm bank & Materai', 'BEBAN', 'D', ''),
('70.16.00', 'B. Pembulatan', 'BEBAN', 'D', ''),
('70.17.00', 'B. Komisi', 'BEBAN', 'D', ''),
('70.18.00', 'B. PPh 23', 'BEBAN', 'D', ''),
('70.19.00', 'B. Pembangunan', 'BEBAN', 'D', ''),
('70.20.00', 'B. Pajak PP 46', 'PAJAK_PENGHASILAN', 'D', 'Beban PPh Final PP 46 (tipe Accurate: EXPS)'),
('70.22.01', 'Pajak Jasa Giro', 'BEBAN', 'D', ''),
('70.22.02', 'Pajak Bunga', 'BEBAN', 'D', ''),
('70.22.03', 'B. Bunga Bank', 'BEBAN', 'D', ''),
('70.24.01', 'B. Asuransi Kendaraan', 'BEBAN', 'D', ''),
('70.24.02', 'B. Asuransi Gedung', 'BEBAN', 'D', ''),
('70.25.00', 'B. Jaminan', 'BEBAN', 'D', ''),
('70.26.00', 'Pend Bunga Deposito', 'PENDAPATAN_LAIN', 'K', ''),
('70.28.00', 'Pend Lain lain - Jasa Giro', 'PENDAPATAN_LAIN', 'K', ''),
('70.30.00', 'Pend Lain lain - Bunga Bank', 'PENDAPATAN_LAIN', 'K', ''),
('70.31.00', 'Pend Lain lain -', 'PENDAPATAN_LAIN', 'K', '');

-- 1b. KOLOM YANG TERLALU PENDEK UNTUK KODE/NAMA AKUN BARU --------------------------
--  - nomor saldo awal (KODEAKUN-0001)       : 10 -> 40 karakter
--  - akun customer & supplier (kode / nama) : 15/25 -> 25/100 karakter
DROP PROCEDURE IF EXISTS `top_v15_lebar`;
DELIMITER $$
CREATE PROCEDURE `top_v15_lebar`(IN p_tabel VARCHAR(64), IN p_kolom VARCHAR(64), IN p_def VARCHAR(255), IN p_min INT)
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel
      AND COLUMN_NAME = p_kolom AND IFNULL(CHARACTER_MAXIMUM_LENGTH, 0) < p_min) = 1 THEN
    SET @q = CONCAT('ALTER TABLE `', p_tabel, '` MODIFY `', p_kolom, '` ', p_def);
    PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
  END IF;
END$$
DELIMITER ;
CALL top_v15_lebar('tbl_acc_saldo_awal', 'id_saldo', 'varchar(40) NOT NULL', 40);
CALL top_v15_lebar('tbl_customer', 'kode_akun', 'varchar(25) NOT NULL DEFAULT ''''', 25);
CALL top_v15_lebar('tbl_customer', 'lawan_kode_akun', 'varchar(25) NOT NULL DEFAULT ''''', 25);
CALL top_v15_lebar('tbl_customer', 'nama_akun', 'varchar(100) NOT NULL DEFAULT ''''', 100);
CALL top_v15_lebar('tbl_customer', 'lawan_nama_akun', 'varchar(100) NOT NULL DEFAULT ''''', 100);
CALL top_v15_lebar('tbl_wh_supplier', 'kode_akun', 'varchar(25) NOT NULL DEFAULT ''''', 25);
CALL top_v15_lebar('tbl_wh_supplier', 'lawan_kode_akun', 'varchar(25) NOT NULL DEFAULT ''''', 25);
CALL top_v15_lebar('tbl_wh_supplier', 'nama_akun', 'varchar(100) NOT NULL DEFAULT ''''', 100);
CALL top_v15_lebar('tbl_wh_supplier', 'lawan_nama_akun', 'varchar(100) NOT NULL DEFAULT ''''', 100);
DROP PROCEDURE IF EXISTS `top_v15_lebar`;

-- 2. KODE AKUN YANG MASIH DIPAKAI TRANSAKSI ------------------------------------------
DROP TEMPORARY TABLE IF EXISTS `tmp_coa_dipakai`;
CREATE TEMPORARY TABLE `tmp_coa_dipakai` (`k` varchar(25) NOT NULL, PRIMARY KEY (`k`))
  ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP PROCEDURE IF EXISTS `top_v15_kumpul`;
DELIMITER $$
CREATE PROCEDURE `top_v15_kumpul`(IN p_tabel VARCHAR(64), IN p_kolom VARCHAR(64))
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel AND COLUMN_NAME = p_kolom) = 1 THEN
    SET @q = CONCAT('INSERT IGNORE INTO tmp_coa_dipakai (k) SELECT DISTINCT CONVERT(TRIM(`', p_kolom, '`) USING utf8mb4) COLLATE utf8mb4_general_ci FROM `',
                    p_tabel, '` WHERE IFNULL(TRIM(`', p_kolom, '`), '''') <> ''''');
    PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
  END IF;
END$$
DELIMITER ;

CALL top_v15_kumpul('tbl_acc_jurnal_umum', 'kode_akun');
CALL top_v15_kumpul('tbl_acc_saldo_awal', 'kode_akun');
CALL top_v15_kumpul('tbl_acc_kas_bank', 'kode_akun_kas');
CALL top_v15_kumpul('tbl_acc_kas_bank', 'kode_akun_tujuan');
CALL top_v15_kumpul('tbl_acc_kas_bank_detail', 'kode_akun');
CALL top_v15_kumpul('tbl_acc_faktur', 'kode_akun_ar_ap');
CALL top_v15_kumpul('tbl_acc_faktur_detail', 'kode_akun');
CALL top_v15_kumpul('tbl_acc_pelunasan', 'kode_akun_kas');
CALL top_v15_kumpul('tbl_acc_aset', 'akun_aset');
CALL top_v15_kumpul('tbl_acc_aset', 'akun_akumulasi');
CALL top_v15_kumpul('tbl_acc_aset', 'akun_beban');
CALL top_v15_kumpul('tbl_acc_aset', 'akun_lawan_perolehan');
CALL top_v15_kumpul('tbl_acc_anggaran', 'kode_akun');
CALL top_v15_kumpul('tbl_acc_setor_pajak', 'kode_akun_pajak');
CALL top_v15_kumpul('tbl_acc_setor_pajak', 'kode_akun_kas');
CALL top_v15_kumpul('tbl_acc_koreksi_fiskal', 'kode_akun');
CALL top_v15_kumpul('tbl_mk_penjualan_bayar', 'kode_akun_kas');
CALL top_v15_kumpul('tbl_customer', 'kode_akun');
CALL top_v15_kumpul('tbl_customer', 'lawan_kode_akun');
CALL top_v15_kumpul('tbl_wh_supplier', 'kode_akun');
CALL top_v15_kumpul('tbl_wh_supplier', 'lawan_kode_akun');
DROP PROCEDURE IF EXISTS `top_v15_kumpul`;

-- 3. AKUN LAMA ------------------------------------------------------------------
-- tidak dipakai -> hapus
DELETE a FROM `tbl_acc_akun` a
WHERE NOT EXISTS (SELECT 1 FROM `tmp_coa_baru` b WHERE b.`k` = a.`kode_akun` COLLATE utf8mb4_general_ci)
  AND NOT EXISTS (SELECT 1 FROM `tmp_coa_dipakai` d WHERE d.`k` = a.`kode_akun` COLLATE utf8mb4_general_ci);

-- masih dipakai -> nonaktif
UPDATE `tbl_acc_akun` a
SET a.`is_active` = 'N',
    a.`keterangan` = 'Akun lama (sebelum daftar akun v15) - masih ada transaksi, jangan dipakai lagi'
WHERE NOT EXISTS (SELECT 1 FROM `tmp_coa_baru` b WHERE b.`k` = a.`kode_akun` COLLATE utf8mb4_general_ci);

-- 4. AKUN BARU -------------------------------------------------------------------
UPDATE `tbl_acc_akun` a JOIN `tmp_coa_baru` b ON b.`k` = a.`kode_akun` COLLATE utf8mb4_general_ci
SET a.`nama_akun` = b.`n`, a.`kategori` = b.`t`, a.`saldo_normal` = b.`s`, a.`is_active` = 'Y', a.`keterangan` = b.`ket`, a.`parent_kode` = '';

INSERT INTO `tbl_acc_akun` (`kode_akun`, `nama_akun`, `kelompok`, `type_akun`, `jenis_beban`, `kategori`, `parent_kode`, `saldo_normal`, `is_active`, `keterangan`)
SELECT b.`k`, b.`n`, '', '', '', b.`t`, '', b.`s`, 'Y', b.`ket`
FROM `tmp_coa_baru` b
WHERE NOT EXISTS (SELECT 1 FROM `tbl_acc_akun` a WHERE a.`kode_akun` = b.`k` COLLATE utf8mb4_general_ci)
ORDER BY b.`k`;

-- 5. PENGATURAN AKUN OTOMATIS -------------------------------------------------------
-- (bisa diubah lagi di menu Accounting > Kelompok Akun & Akun Pemasok / Perpajakan / Penjualan Unit)
INSERT INTO `tbl_acc_setting` (`kunci`, `nilai`) VALUES
('akun_laba_ditahan',        '45.02.00'),  -- Saldo Laba Tahun Lalu
('akun_laba_berjalan',       ''),          -- tidak ada di daftar akun (laba berjalan dihitung otomatis di Neraca)
('akun_piutang',             '10.08.21'),  -- Piutang Truck - Chasis (bawaan faktur penjualan & penjualan unit)
('akun_hutang',              '40.02.00'),  -- Hutang Dagang
('akun_pendapatan_default',  '50.00.01'),  -- Penjualan Chasis/Unit
('akun_beban_default',       '70.02.01'),  -- B. Kantor
('akun_ppn_keluaran',        '40.05.05'),  -- Hutang PPn
('akun_ppn_masukan',         '10.10.05'),  -- Uang Muka PPn
('akun_hutang_ppn',          '40.05.05'),  -- Hutang PPn
('akun_pph22_dimuka',        '10.10.02'),  -- Uang Muka PPh 22
('akun_pph23_dimuka',        '10.10.03'),  -- Uang Muka PPh 23
('akun_pph25_dimuka',        '10.10.04'),  -- Uang Muka PPh 25
('akun_hutang_pph21',        '40.05.01'),  -- Hutang Pajak PPh 21
('akun_hutang_pph23',        '40.05.03'),  -- Hutang Pajak PPh 23
('akun_hutang_pph42',        '40.05.04'),  -- Hutang Pajak PPh 4 (2)
('akun_hutang_pph_badan',    '40.05.06'),  -- Hutang Pajak PPh 29
('akun_beban_pph_badan',     '70.10.04'),  -- B. PPh
('akun_beban_pph_final',     '70.20.00'),  -- B. Pajak PP 46
('akun_akumulasi_default',   '22.11.03'),  -- Akum Peny Inventaris
('akun_beban_susut_default', '70.13.02'),  -- B. Penyusutan Inventaris
('akun_laba_pelepasan_aset', '70.31.00'),  -- Pend Lain lain -
('akun_rugi_pelepasan_aset', ''),          -- belum ada akun beban lain-lain di daftar akun
('mk_akun_pendapatan',       '50.00.01'),  -- Penjualan Chasis/Unit
('mk_akun_bbn',              '40.02.07'),  -- Hutang BBn
('mk_akun_beban_fee',        '70.17.00'),  -- B. Komisi
('mk_akun_hutang_fee',       '40.03.00'),  -- Hutang Biaya
('mk_akun_kas',              '10.03.01')   -- BCA 065-877-5777
ON DUPLICATE KEY UPDATE `nilai` = VALUES(`nilai`);

-- stock opname (disimpan di pengaturan gudang)
DROP PROCEDURE IF EXISTS `top_v15_wh`;
DELIMITER $$
CREATE PROCEDURE `top_v15_wh`()
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_wh_setting') = 1 THEN
    INSERT INTO `tbl_wh_setting` (`kunci`, `nilai`) VALUES
      ('akun_persediaan', '10.09.02'),          -- Persediaan Sparepart
      ('akun_selisih_persediaan', '65.02.00')   -- HPP Sparepart
    ON DUPLICATE KEY UPDATE `nilai` = VALUES(`nilai`);
  END IF;
END$$
DELIMITER ;
CALL top_v15_wh();
DROP PROCEDURE IF EXISTS `top_v15_wh`;
DELETE FROM `tbl_acc_setting` WHERE `kunci` IN ('akun_persediaan', 'akun_selisih_persediaan');

-- pengaturan lain yang masih menunjuk akun lama dikosongkan (agar diisi ulang)
UPDATE `tbl_acc_setting` s
SET s.`nilai` = ''
WHERE (s.`kunci` LIKE 'akun\_%' OR s.`kunci` LIKE 'mk\_akun\_%')
  AND s.`nilai` <> ''
  AND NOT EXISTS (SELECT 1 FROM `tmp_coa_baru` b WHERE b.`k` = s.`nilai` COLLATE utf8mb4_general_ci);

-- 6. PETA AKUN LAMA -> AKUN BARU (untuk memindahkan transaksi lama, lihat migrasi_v15b) ------
CREATE TABLE IF NOT EXISTS `tbl_acc_peta_akun_v15` (
  `kode_lama` varchar(25) NOT NULL,
  `nama_lama` varchar(150) NOT NULL DEFAULT '',
  `kode_baru` varchar(25) NOT NULL DEFAULT '' COMMENT 'isi / ubah sebelum menjalankan migrasi_v15b',
  `catatan` varchar(255) NOT NULL DEFAULT '',
  `diterapkan` datetime DEFAULT NULL,
  PRIMARY KEY (`kode_lama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TEMPORARY TABLE IF EXISTS `tmp_coa_usul`;
CREATE TEMPORARY TABLE `tmp_coa_usul` (`l` varchar(25) NOT NULL, `b` varchar(25) NOT NULL, `c` varchar(255) NOT NULL, PRIMARY KEY (`l`))
  ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `tmp_coa_usul` (`l`, `b`, `c`) VALUES
('111', '10.01.00', ''),
('11100000', '10.01.00', ''),
('112', '10.03.01', 'Bank lama -> BCA, ubah bila rekening lain'),
('113', '', 'PENYERTAAN: tidak ada padanan, isi manual'),
('114', '10.08.99', 'Piutang umum -> Piutang Lainnya, ubah bila perlu'),
('115', '10.09.05', ''),
('116', '10.09.04', 'WIP karoseri -> Persediaan Karoseri'),
('11510001', '10.09.04', ''),
('111520001', '10.09.04', ''),
('11530001', '10.09.04', ''),
('11540001', '10.09.04', ''),
('11550001', '10.09.03', 'Material jok -> Persediaan Bangku'),
('117', '10.10.12', ''),
('118', '10.10.12', ''),
('121', '11.11.02', 'Tanah/Bangunan -> Bangunan; pisahkan tanah bila ada'),
('122', '11.11.04', ''),
('123', '11.11.03', ''),
('124', '11.11.03', ''),
('129', '22.11.03', ''),
('1290', '22.11.03', ''),
('131', '', 'Biaya pendirian: tidak ada padanan, isi manual'),
('1191', '10.10.05', ''),
('1192', '10.10.02', ''),
('1193', '10.10.03', ''),
('1194', '10.10.04', ''),
('211', '40.02.00', ''),
('21111001', '40.02.00', ''),
('21121001', '40.02.00', ''),
('21131001', '40.02.00', ''),
('21141001', '40.02.00', ''),
('21151001', '40.02.00', ''),
('212', '40.06.00', ''),
('213', '40.03.00', ''),
('214', '40.07.04', 'Pendapatan diterima dimuka -> Karoseri, ubah bila perlu'),
('215', '40.02.07', ''),
('216', '40.03.00', ''),
('221', '40.01.00', ''),
('2191', '40.05.05', ''),
('2192', '40.05.05', ''),
('2193', '40.05.01', ''),
('2194', '40.05.03', ''),
('2195', '40.05.04', ''),
('2196', '40.05.06', ''),
('311', '45.01.00', ''),
('321', '45.02.00', ''),
('322', '45.02.00', ''),
('411', '50.00.03', 'Pendapatan repair body -> Penjualan Karoseri'),
('412', '50.01.03', 'Pendapatan jok -> Penjualan Bus - Seat'),
('413', '50.00.01', ''),
('511', '65.03.00', ''),
('512', '65.03.00', ''),
('513', '65.06.00', ''),
('521', '70.01.01', ''),
('522', '70.02.01', ''),
('523', '70.02.01', ''),
('524', '70.02.01', ''),
('525', '70.02.01', ''),
('525001', '70.02.10', ''),
('525002', '70.02.02', ''),
('525003', '70.02.01', ''),
('526', '70.07.00', ''),
('527', '70.13.02', ''),
('52700000', '70.13.02', ''),
('528', '70.02.01', ''),
('531', '', 'Biaya lain-lain: tidak ada akun beban lain-lain, isi manual'),
('532', '70.31.00', ''),
('541', '70.10.04', ''),
('542', '70.20.00', '');

INSERT IGNORE INTO `tbl_acc_peta_akun_v15` (`kode_lama`, `nama_lama`, `kode_baru`, `catatan`)
SELECT a.`kode_akun`, MAX(a.`nama_akun`), IFNULL(MAX(u.`b`), ''),
       IFNULL(NULLIF(MAX(u.`c`), ''), IF(MAX(u.`b`) IS NULL, 'Belum ada usulan, isi manual', ''))
FROM `tbl_acc_akun` a
LEFT JOIN `tmp_coa_usul` u ON u.`l` = a.`kode_akun` COLLATE utf8mb4_general_ci
WHERE a.`is_active` = 'N'
  AND NOT EXISTS (SELECT 1 FROM `tmp_coa_baru` b WHERE b.`k` = a.`kode_akun` COLLATE utf8mb4_general_ci)
GROUP BY a.`kode_akun`;

-- kode yang ada di transaksi tetapi tidak pernah terdaftar di daftar akun
INSERT IGNORE INTO `tbl_acc_peta_akun_v15` (`kode_lama`, `nama_lama`, `kode_baru`, `catatan`)
SELECT d.`k`, '(tidak ada di daftar akun)', IFNULL(u.`b`, ''),
       CONCAT('Kode hanya ada di transaksi', IF(u.`b` IS NULL, ', isi manual', ''))
FROM `tmp_coa_dipakai` d
LEFT JOIN `tmp_coa_usul` u ON u.`l` = d.`k`
WHERE NOT EXISTS (SELECT 1 FROM `tbl_acc_akun` a WHERE a.`kode_akun` = d.`k` COLLATE utf8mb4_general_ci)
  AND NOT EXISTS (SELECT 1 FROM `tmp_coa_baru` b WHERE b.`k` = d.`k`);

DROP TEMPORARY TABLE IF EXISTS `tmp_coa_usul`;
DROP TEMPORARY TABLE IF EXISTS `tmp_coa_baru`;
DROP TEMPORARY TABLE IF EXISTS `tmp_coa_dipakai`;
SET SQL_MODE = @OLD_SQL_MODE15;

-- 7. CEK HASIL ---------------------------------------------------------------------
SELECT `kategori` AS tipe_akun, SUM(`is_active` = 'Y') AS akun_aktif, SUM(`is_active` = 'N') AS akun_lama_nonaktif
FROM `tbl_acc_akun` GROUP BY `kategori` ORDER BY `kategori`;
SELECT `kunci`, `nilai` FROM `tbl_acc_setting` WHERE `kunci` LIKE 'akun\_%' OR `kunci` LIKE 'mk\_akun\_%' ORDER BY `kunci`;
SELECT `kode_lama`, `nama_lama`, `kode_baru`, `catatan` FROM `tbl_acc_peta_akun_v15` ORDER BY `kode_lama`;
-- selesai v15. Langkah berikut (disarankan): periksa tbl_acc_peta_akun_v15, lalu jalankan migrasi_v15b_pindah_transaksi_akun_lama.sql
