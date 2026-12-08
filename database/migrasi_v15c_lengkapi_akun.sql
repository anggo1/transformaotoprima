-- Dijalankan di lokal & server 2026-12-07 16:5x (setelah v15 dan v15b).
-- TOP ERP v15c - lengkapi akun tanpa padanan + koreksi peta 526 (aman dijalankan ulang)
SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;
-- 1. jurnal lama kode 526 = BIAYA PEMELIHARAAN -> 70.07.00
UPDATE tbl_acc_jurnal_umum j JOIN tbl_acc_jurnal_umum_bak_v15b b ON b.id_jurnal = j.id_jurnal AND b.kode_akun = '526'
SET j.kode_akun = '70.07.00', j.nama_akun = 'B. Pemeliharaan';
UPDATE tbl_acc_peta_akun_v15 SET kode_baru = '70.07.00', catatan = 'Jurnal lama = Biaya Pemeliharaan' WHERE kode_lama = '526';
-- 2. akun tambahan (tidak ada di DAFTAR_AKUN_TOP.xlsx)
INSERT INTO tbl_acc_akun (kode_akun, nama_akun, kelompok, type_akun, jenis_beban, kategori, parent_kode, saldo_normal, is_active, keterangan)
SELECT x.k, x.n, '', '', '', x.t, '', 'D', 'Y', 'Tambahan v15 (tidak ada di DAFTAR_AKUN_TOP.xlsx)' FROM (
  SELECT '12.01.00' AS k, 'Penyertaan' AS n, 'ASET_LAIN' AS t UNION ALL
  SELECT '12.02.00', 'Biaya Pendirian Perusahaan', 'ASET_LAIN' UNION ALL
  SELECT '70.32.00', 'B. Lain-lain', 'BEBAN_LAIN'
) x WHERE NOT EXISTS (SELECT 1 FROM tbl_acc_akun a WHERE a.kode_akun = x.k);
-- 3. peta akun lama -> akun tambahan
UPDATE tbl_acc_peta_akun_v15 SET kode_baru = '12.01.00', catatan = 'Akun tambahan v15' WHERE kode_lama = '113';
UPDATE tbl_acc_peta_akun_v15 SET kode_baru = '12.02.00', catatan = 'Akun tambahan v15' WHERE kode_lama = '131';
UPDATE tbl_acc_peta_akun_v15 SET kode_baru = '70.32.00', catatan = 'Akun tambahan v15' WHERE kode_lama = '531';
-- 4. akun rugi pelepasan aset
INSERT INTO tbl_acc_setting (kunci, nilai) VALUES ('akun_rugi_pelepasan_aset', '70.32.00') ON DUPLICATE KEY UPDATE nilai = '70.32.00';

-- lalu terapkan ulang peta (isi migrasi_v15b):
-- ============================================================================
--  TOP ERP v15b - Pindahkan transaksi akun lama ke daftar akun baru (opsional, disarankan)
--
--  Jalankan SETELAH migrasi_v15_daftar_akun.sql dan SETELAH memeriksa tabel
--  tbl_acc_peta_akun_v15 (kolom kode_baru). Baris dengan kode_baru kosong / tidak ada
--  di daftar akun DILEWATI - akun lamanya tetap ada (nonaktif).
--
--  Yang dilakukan:
--   1. Cadangan tabel transaksi -> *_bak_v15b
--   2. Semua transaksi (jurnal, saldo awal, kas & bank, faktur, pelunasan, aset,
--      anggaran, setoran pajak, koreksi fiskal, penjualan unit, customer, supplier)
--      yang memakai kode lama diganti ke kode baru, nama akun ikut diperbarui
--   3. Anggaran beberapa akun lama yang dipetakan ke satu akun baru dijumlahkan
--   4. Akun lama yang sudah dipindah dihapus dari daftar akun
--  Aman dijalankan ulang (setelah kode_baru dilengkapi, jalankan lagi).
-- ============================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;
SET @OLD_SQL_MODE15B = @@SQL_MODE;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- peta yang sah: kode_baru ada di daftar akun & aktif
DROP TEMPORARY TABLE IF EXISTS `tmp_peta`;
CREATE TEMPORARY TABLE `tmp_peta` (`l` varchar(25) NOT NULL, `b` varchar(25) NOT NULL, `n` varchar(150) NOT NULL, PRIMARY KEY (`l`))
  ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `tmp_peta` (`l`, `b`, `n`)
SELECT p.`kode_lama`, a.`kode_akun`, a.`nama_akun`
FROM `tbl_acc_peta_akun_v15` p
JOIN `tbl_acc_akun` a ON a.`kode_akun` = TRIM(p.`kode_baru`) AND a.`is_active` = 'Y'
WHERE TRIM(p.`kode_baru`) <> '' AND p.`kode_lama` <> TRIM(p.`kode_baru`);

DROP PROCEDURE IF EXISTS `top_v15b_bak`;
DROP PROCEDURE IF EXISTS `top_v15b_ganti`;
DELIMITER $$
CREATE PROCEDURE `top_v15b_bak`(IN p_tabel VARCHAR(64))
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel) = 1
     AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = CONCAT(p_tabel, '_bak_v15b')) = 0 THEN
    SET @q = CONCAT('CREATE TABLE `', p_tabel, '_bak_v15b` AS SELECT * FROM `', p_tabel, '`');
    PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
  END IF;
END$$
-- ganti kode di satu kolom; p_nama = kolom nama akun pasangan (boleh kosong)
CREATE PROCEDURE `top_v15b_ganti`(IN p_tabel VARCHAR(64), IN p_kolom VARCHAR(64), IN p_nama VARCHAR(64))
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel AND COLUMN_NAME = p_kolom) = 1 THEN
    IF p_nama <> '' AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel AND COLUMN_NAME = p_nama) = 1 THEN
      SET @q = CONCAT('UPDATE `', p_tabel, '` t JOIN tmp_peta p ON p.l = CONVERT(TRIM(t.`', p_kolom, '`) USING utf8mb4) COLLATE utf8mb4_general_ci ',
                      'SET t.`', p_kolom, '` = p.b, t.`', p_nama, '` = p.n');
    ELSE
      SET @q = CONCAT('UPDATE `', p_tabel, '` t JOIN tmp_peta p ON p.l = CONVERT(TRIM(t.`', p_kolom, '`) USING utf8mb4) COLLATE utf8mb4_general_ci ',
                      'SET t.`', p_kolom, '` = p.b');
    END IF;
    PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
  END IF;
END$$
DELIMITER ;

-- 1. CADANGAN -------------------------------------------------------------------
CALL top_v15b_bak('tbl_acc_jurnal_umum');
CALL top_v15b_bak('tbl_acc_saldo_awal');
CALL top_v15b_bak('tbl_acc_kas_bank');
CALL top_v15b_bak('tbl_acc_kas_bank_detail');
CALL top_v15b_bak('tbl_acc_faktur');
CALL top_v15b_bak('tbl_acc_faktur_detail');
CALL top_v15b_bak('tbl_acc_pelunasan');
CALL top_v15b_bak('tbl_acc_aset');
CALL top_v15b_bak('tbl_acc_anggaran');
CALL top_v15b_bak('tbl_acc_setor_pajak');
CALL top_v15b_bak('tbl_acc_koreksi_fiskal');
CALL top_v15b_bak('tbl_mk_penjualan_bayar');
CALL top_v15b_bak('tbl_customer');
CALL top_v15b_bak('tbl_wh_supplier');
CALL top_v15b_bak('tbl_acc_akun');

-- 2. GANTI KODE AKUN DI TRANSAKSI -------------------------------------------------
CALL top_v15b_ganti('tbl_acc_jurnal_umum', 'kode_akun', 'nama_akun');
CALL top_v15b_ganti('tbl_acc_saldo_awal', 'kode_akun', 'nama_akun');
CALL top_v15b_ganti('tbl_acc_kas_bank', 'kode_akun_kas', '');
CALL top_v15b_ganti('tbl_acc_kas_bank', 'kode_akun_tujuan', '');
CALL top_v15b_ganti('tbl_acc_kas_bank_detail', 'kode_akun', '');
CALL top_v15b_ganti('tbl_acc_faktur', 'kode_akun_ar_ap', '');
CALL top_v15b_ganti('tbl_acc_faktur_detail', 'kode_akun', '');
CALL top_v15b_ganti('tbl_acc_pelunasan', 'kode_akun_kas', '');
CALL top_v15b_ganti('tbl_acc_aset', 'akun_aset', '');
CALL top_v15b_ganti('tbl_acc_aset', 'akun_akumulasi', '');
CALL top_v15b_ganti('tbl_acc_aset', 'akun_beban', '');
CALL top_v15b_ganti('tbl_acc_aset', 'akun_lawan_perolehan', '');
CALL top_v15b_ganti('tbl_acc_setor_pajak', 'kode_akun_pajak', '');
CALL top_v15b_ganti('tbl_acc_setor_pajak', 'kode_akun_kas', '');
CALL top_v15b_ganti('tbl_acc_koreksi_fiskal', 'kode_akun', '');
CALL top_v15b_ganti('tbl_mk_penjualan_bayar', 'kode_akun_kas', '');
CALL top_v15b_ganti('tbl_customer', 'kode_akun', 'nama_akun');
CALL top_v15b_ganti('tbl_customer', 'lawan_kode_akun', 'lawan_nama_akun');
CALL top_v15b_ganti('tbl_wh_supplier', 'kode_akun', 'nama_akun');
CALL top_v15b_ganti('tbl_wh_supplier', 'lawan_kode_akun', 'lawan_nama_akun');

-- pengaturan yang masih menunjuk kode lama
UPDATE `tbl_acc_setting` s JOIN `tmp_peta` p ON p.`l` = s.`nilai` SET s.`nilai` = p.`b`;

-- 3. ANGGARAN: gabungkan (beberapa akun lama bisa menjadi satu akun baru) -------------
DROP PROCEDURE IF EXISTS `top_v15b_anggaran`;
DELIMITER $$
CREATE PROCEDURE `top_v15b_anggaran`()
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_acc_anggaran') = 1 THEN
    INSERT INTO `tbl_acc_anggaran` (`tahun`, `kode_akun`, `b01`, `b02`, `b03`, `b04`, `b05`, `b06`, `b07`, `b08`, `b09`, `b10`, `b11`, `b12`)
    SELECT g.`tahun`, p.`b`, SUM(g.`b01`), SUM(g.`b02`), SUM(g.`b03`), SUM(g.`b04`), SUM(g.`b05`), SUM(g.`b06`),
           SUM(g.`b07`), SUM(g.`b08`), SUM(g.`b09`), SUM(g.`b10`), SUM(g.`b11`), SUM(g.`b12`)
    FROM `tbl_acc_anggaran` g JOIN `tmp_peta` p ON p.`l` = g.`kode_akun`
    GROUP BY g.`tahun`, p.`b`
    ON DUPLICATE KEY UPDATE `b01` = `b01` + VALUES(`b01`), `b02` = `b02` + VALUES(`b02`), `b03` = `b03` + VALUES(`b03`),
      `b04` = `b04` + VALUES(`b04`), `b05` = `b05` + VALUES(`b05`), `b06` = `b06` + VALUES(`b06`), `b07` = `b07` + VALUES(`b07`),
      `b08` = `b08` + VALUES(`b08`), `b09` = `b09` + VALUES(`b09`), `b10` = `b10` + VALUES(`b10`), `b11` = `b11` + VALUES(`b11`),
      `b12` = `b12` + VALUES(`b12`);
    DELETE g FROM `tbl_acc_anggaran` g JOIN `tmp_peta` p ON p.`l` = g.`kode_akun`;
  END IF;
END$$
DELIMITER ;
CALL top_v15b_anggaran();

-- 4. HAPUS AKUN LAMA YANG SUDAH DIPINDAH ----------------------------------------------
DELETE a FROM `tbl_acc_akun` a JOIN `tmp_peta` p ON p.`l` = a.`kode_akun`;
UPDATE `tbl_acc_peta_akun_v15` x JOIN `tmp_peta` p ON p.`l` = x.`kode_lama` SET x.`diterapkan` = NOW();

DROP PROCEDURE IF EXISTS `top_v15b_bak`;
DROP PROCEDURE IF EXISTS `top_v15b_ganti`;
DROP PROCEDURE IF EXISTS `top_v15b_anggaran`;
DROP TEMPORARY TABLE IF EXISTS `tmp_peta`;
SET SQL_MODE = @OLD_SQL_MODE15B;

-- 5. CEK HASIL ---------------------------------------------------------------------------
-- akun lama yang BELUM dipindah (kode_baru kosong / salah) - lengkapi lalu jalankan ulang
SELECT `kode_lama`, `nama_lama`, `kode_baru`, `catatan` FROM `tbl_acc_peta_akun_v15` WHERE `diterapkan` IS NULL ORDER BY `kode_lama`;
-- jurnal harus tetap seimbang
SELECT ROUND(SUM(`debit`), 2) AS total_debit, ROUND(SUM(`kredit`), 2) AS total_kredit FROM `tbl_acc_jurnal_umum` WHERE `status` = 'Y';
-- selesai v15b
