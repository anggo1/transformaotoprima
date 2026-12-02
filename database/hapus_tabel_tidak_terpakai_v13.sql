/* TOP ERP v13 - Hapus tabel yang tidak dipakai program.
   Urutan: backup database -> migrasi_v13_customer_opname.sql -> file ini. Aman dijalankan berulang. */

DROP TABLE IF EXISTS jenis_file;
DROP TABLE IF EXISTS profil_system;
DROP TABLE IF EXISTS tbl_wh_detail_stok;
DROP TABLE IF EXISTS tbl_wh_wo_keluar;
DROP TABLE IF EXISTS tbl_wh_customer_lama;
DROP VIEW IF EXISTS tbl_wh_customer;

/* OPSIONAL: hapus ci_sessions HANYA bila config.php server berisi $config['sess_driver'] = 'files';
   Bila 'database', JANGAN dihapus. Untuk menghapus, jalankan terpisah:  DROP TABLE IF EXISTS ci_sessions;  */

/* Hasil: daftar semua tabel + jumlah baris, untuk dibandingkan server vs lokal */
SELECT TABLE_NAME AS tabel, TABLE_TYPE AS jenis, TABLE_ROWS AS perkiraan_baris
FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME;
