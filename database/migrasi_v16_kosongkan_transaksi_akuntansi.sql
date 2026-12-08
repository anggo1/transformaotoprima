-- ============================================================================
--  TOP ERP v16 - Kosongkan TRANSAKSI akuntansi (data uji coba) sebelum dipakai resmi
--
--  DIKOSONGKAN (transaksi):
--    tbl_acc_jurnal_umum        jurnal umum + semua jurnal otomatis
--    tbl_acc_saldo_awal         saldo awal
--    tbl_acc_kas_bank(_detail)  kas & bank masuk / keluar / transfer
--    tbl_acc_faktur(_detail)    faktur piutang & hutang
--    tbl_acc_pelunasan          penerimaan piutang / pembayaran hutang
--    tbl_acc_aset, _aset_susut  aset tetap & riwayat penyusutan
--    tbl_acc_anggaran           anggaran
--    tbl_acc_setor_pajak        setoran pajak
--    tbl_acc_koreksi_fiskal     koreksi fiskal
--    tbl_acc_periode            status tutup buku per bulan (semua periode jadi terbuka)
--
--  TIDAK DIUBAH (master & pengaturan):
--    daftar akun, pengaturan akun, kelompok/type/jenis akun, peta akun v15,
--    customer, supplier, barang & stok gudang, SPK / penjualan unit, user & menu
--
--  DILEPAS KAITANNYA (datanya tetap ada, hanya penanda "sudah diposting" dihapus):
--    tbl_mk_penjualan.id_faktur / ref_fee   -> penjualan unit bisa diposting ulang
--    tbl_mk_penjualan_bayar.id_pelunasan    -> pembayaran bisa diposting ulang
--    tbl_wh_so.no_ref_jurnal                -> nomor jurnal stock opname yang sudah tidak ada
--
--  Cadangan otomatis: setiap tabel yang dikosongkan disalin ke <nama>_bak_v16
--  Aman dijalankan ulang (cadangan tidak ditimpa).
-- ============================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;

DROP PROCEDURE IF EXISTS `top_v16_kosong`;
DROP PROCEDURE IF EXISTS `top_v16_lepas`;
DELIMITER $$
CREATE PROCEDURE `top_v16_kosong`(IN p_tabel VARCHAR(64))
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel AND TABLE_TYPE = 'BASE TABLE') = 1 THEN
    IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = CONCAT(p_tabel, '_bak_v16')) = 0 THEN
      SET @q = CONCAT('CREATE TABLE `', p_tabel, '_bak_v16` AS SELECT * FROM `', p_tabel, '`');
      PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
    END IF;
    SET @q = CONCAT('TRUNCATE TABLE `', p_tabel, '`');
    PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
  END IF;
END$$
-- set satu kolom ke nilai kosong bila tabel & kolomnya ada
CREATE PROCEDURE `top_v16_lepas`(IN p_tabel VARCHAR(64), IN p_kolom VARCHAR(64), IN p_nilai VARCHAR(10))
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel AND COLUMN_NAME = p_kolom) = 1 THEN
    SET @q = CONCAT('UPDATE `', p_tabel, '` SET `', p_kolom, '` = ', p_nilai);
    PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
  END IF;
END$$
DELIMITER ;

-- 1. KOSONGKAN TRANSAKSI AKUNTANSI ------------------------------------------------
CALL top_v16_kosong('tbl_acc_jurnal_umum');
CALL top_v16_kosong('tbl_acc_saldo_awal');
CALL top_v16_kosong('tbl_acc_kas_bank');
CALL top_v16_kosong('tbl_acc_kas_bank_detail');
CALL top_v16_kosong('tbl_acc_faktur');
CALL top_v16_kosong('tbl_acc_faktur_detail');
CALL top_v16_kosong('tbl_acc_pelunasan');
CALL top_v16_kosong('tbl_acc_aset');
CALL top_v16_kosong('tbl_acc_aset_susut');
CALL top_v16_kosong('tbl_acc_anggaran');
CALL top_v16_kosong('tbl_acc_setor_pajak');
CALL top_v16_kosong('tbl_acc_koreksi_fiskal');
CALL top_v16_kosong('tbl_acc_periode');

-- 2. LEPAS PENANDA "SUDAH DIPOSTING" DI MODUL LAIN ------------------------------------
CALL top_v16_lepas('tbl_mk_penjualan', 'id_faktur', 'NULL');
CALL top_v16_lepas('tbl_mk_penjualan', 'ref_fee', '''''');
CALL top_v16_lepas('tbl_mk_penjualan_bayar', 'id_pelunasan', 'NULL');
CALL top_v16_lepas('tbl_wh_so', 'no_ref_jurnal', '''''');

DROP PROCEDURE IF EXISTS `top_v16_kosong`;
DROP PROCEDURE IF EXISTS `top_v16_lepas`;

-- 3. CEK HASIL (semua harus 0) ----------------------------------------------------------
SELECT 'jurnal' AS tabel, COUNT(*) AS baris FROM tbl_acc_jurnal_umum
UNION ALL SELECT 'saldo_awal', COUNT(*) FROM tbl_acc_saldo_awal
UNION ALL SELECT 'kas_bank', COUNT(*) FROM tbl_acc_kas_bank
UNION ALL SELECT 'faktur', COUNT(*) FROM tbl_acc_faktur
UNION ALL SELECT 'pelunasan', COUNT(*) FROM tbl_acc_pelunasan
UNION ALL SELECT 'aset', COUNT(*) FROM tbl_acc_aset;
-- master tetap ada
SELECT COUNT(*) AS jumlah_akun_aktif FROM tbl_acc_akun WHERE is_active = 'Y';

-- ---------------------------------------------------------------------------------------
-- 4. OPSIONAL - hapus tabel cadangan migrasi v15 (berisi salinan data uji lama).
--    Jalankan HANYA setelah yakin semuanya benar. Hapus tanda "-- " di depan baris berikut.
-- ---------------------------------------------------------------------------------------
-- DROP TABLE IF EXISTS tbl_acc_akun_bak_v15, tbl_acc_setting_bak_v15, tbl_acc_akun_bak_v15b,
--   tbl_acc_jurnal_umum_bak_v15b, tbl_acc_saldo_awal_bak_v15b, tbl_acc_kas_bank_bak_v15b,
--   tbl_acc_kas_bank_detail_bak_v15b, tbl_acc_faktur_bak_v15b, tbl_acc_faktur_detail_bak_v15b,
--   tbl_acc_pelunasan_bak_v15b, tbl_acc_aset_bak_v15b, tbl_acc_anggaran_bak_v15b,
--   tbl_acc_setor_pajak_bak_v15b, tbl_acc_koreksi_fiskal_bak_v15b, tbl_mk_penjualan_bayar_bak_v15b,
--   tbl_customer_bak_v15b, tbl_wh_supplier_bak_v15b;
-- selesai v16
