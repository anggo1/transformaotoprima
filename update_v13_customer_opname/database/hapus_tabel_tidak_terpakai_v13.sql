-- ============================================================================
--  TOP ERP v13 - Hapus tabel yang tidak dipakai program
--  URUTAN: (1) backup  (2) jalankan migrasi_v13_customer_opname.sql  (3) jalankan file ini.
--  Aman dijalankan berulang (IF EXISTS).
--
--  BACKUP DULU (di server, satu baris):
--    mysqldump -u root -p db_transforma_oto_prima jenis_file profil_system tbl_wh_customer_lama tbl_wh_detail_stok tbl_wh_wo_keluar > backup_tabel_dihapus_v13.sql
--  atau backup seluruh database:
--    mysqldump -u root -p --routines db_transforma_oto_prima > backup_full_sebelum_v13.sql
-- ============================================================================

-- 1. Cek dulu: tabel yang akan dihapus beserta jumlah barisnya
SELECT TABLE_NAME AS tabel, TABLE_TYPE AS jenis, TABLE_ROWS AS perkiraan_baris
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('jenis_file', 'profil_system', 'tbl_wh_customer_lama', 'tbl_wh_detail_stok', 'tbl_wh_wo_keluar', 'tbl_wh_customer', 'ci_sessions');

-- 2. Hapus
-- tidak dirujuk satu baris kode pun (sisa template / fitur lama)
DROP TABLE IF EXISTS jenis_file;
DROP TABLE IF EXISTS profil_system;
DROP TABLE IF EXISTS tbl_wh_detail_stok;
DROP TABLE IF EXISTS tbl_wh_wo_keluar;            -- part keluar WO kini di tbl_after_sales_part_request / tbl_wh_part_keluar
-- customer gudang lama: isinya sudah dipindah ke master tbl_customer (v8 / v13)
DROP TABLE IF EXISTS tbl_wh_customer_lama;
-- VIEW kompatibilitas customer gudang: program v13 langsung memakai tbl_customer
DROP VIEW IF EXISTS tbl_wh_customer;

-- 3. OPSIONAL - tabel sesi login di database.
--    Hapus HANYA bila application/config/config.php di server berisi  $config['sess_driver'] = 'files';
--    Bila berisi 'database' (sess_save_path = 'ci_sessions'), JANGAN dihapus: semua orang tidak bisa login.
-- DROP TABLE IF EXISTS ci_sessions;

-- 4. Hasil: daftar seluruh tabel + jumlah baris, untuk dibandingkan antara server & komputer lokal
SELECT TABLE_NAME AS tabel, TABLE_TYPE AS jenis, TABLE_ROWS AS perkiraan_baris, ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024) AS ukuran_kb
FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME;
