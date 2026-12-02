-- ============================================================================
--  TOP ERP v8 - Menu & hak akses (per level + per user + wilayah), customer tunggal,
--  diskon nominal / persen per wilayah, diskon per part di group.
--  Jalankan SETELAH migrasi_v7. Aman dijalankan berulang. MySQL 5.7/8.0, MariaDB 10.3+
-- ============================================================================
SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS top_add_col;
DELIMITER $$
CREATE PROCEDURE top_add_col(IN t VARCHAR(64), IN c VARCHAR(64), IN def TEXT)
BEGIN
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND TABLE_TYPE = 'BASE TABLE') = 1
     AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = c) = 0 THEN
    SET @q = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `', c, '` ', def);
    PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
  END IF;
END$$
DELIMITER ;

-- 1. Hak akses: keterangan & wilayah per level, hak khusus per user (menimpa hak level)
CALL top_add_col('tbl_userlevel', 'keterangan', 'varchar(150) NOT NULL DEFAULT ''''');
CALL top_add_col('tbl_userlevel', 'wilayah', 'varchar(150) NOT NULL DEFAULT '''' COMMENT ''kosong = semua wilayah; selain itu nama_kota dipisah koma''');
CALL top_add_col('tbl_user', 'wilayah_akses', 'varchar(150) NOT NULL DEFAULT '''' COMMENT ''kosong = ikut level; * = semua; selain itu nama_kota dipisah koma''');
CALL top_add_col('tbl_user', 'terakhir_login', 'datetime NULL DEFAULT NULL');
CREATE TABLE IF NOT EXISTS tbl_akses_user (
  id int NOT NULL AUTO_INCREMENT,
  id_user int NOT NULL,
  id_submenu int NOT NULL,
  view_level enum('Y','N') NOT NULL DEFAULT 'N',
  add_level enum('Y','N') NOT NULL DEFAULT 'N',
  edit_level enum('Y','N') NOT NULL DEFAULT 'N',
  delete_level enum('Y','N') NOT NULL DEFAULT 'N',
  print_level enum('Y','N') NOT NULL DEFAULT 'N',
  upload_level enum('Y','N') NOT NULL DEFAULT 'N',
  PRIMARY KEY (id), UNIQUE KEY uk_akses_user (id_user, id_submenu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Menu "Marketing Sales" ber-id 0 (tidak valid untuk primary key) -> id baru
SET @baru = (SELECT IFNULL(MAX(id_menu), 0) + 1 FROM tbl_menu);
SET @ada0 = (SELECT COUNT(*) FROM tbl_menu WHERE id_menu = 0);
SET @q = IF(@ada0 > 0, CONCAT('UPDATE tbl_submenu SET id_menu = ', @baru, ' WHERE id_menu = 0'), 'DO 0'); PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
SET @q = IF(@ada0 > 0, CONCAT('UPDATE tbl_akses_menu SET id_menu = ', @baru, ' WHERE id_menu = 0'), 'DO 0'); PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
SET @q = IF(@ada0 > 0, CONCAT('UPDATE tbl_menu SET id_menu = ', @baru, ' WHERE id_menu = 0'), 'DO 0'); PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- 3. Hak akses yatim (submenu / menu sudah dihapus)
DELETE a FROM tbl_akses_submenu a LEFT JOIN tbl_submenu s ON s.id_submenu = a.id_submenu WHERE s.id_submenu IS NULL;
DELETE a FROM tbl_akses_menu a LEFT JOIN tbl_menu m ON m.id_menu = a.id_menu WHERE m.id_menu IS NULL;
-- submenu tanpa menu induk (modul lama) dinonaktifkan; bisa dipindah ke menu lain di halaman Menu
UPDATE tbl_submenu s LEFT JOIN tbl_menu m ON m.id_menu = s.id_menu SET s.is_active = 'N' WHERE m.id_menu IS NULL;

-- 4. Diskon: nominal / persen, wilayah, diskon per part di group
CALL top_add_col('tbl_disc_customer', 'tipe_jasa', 'enum(''P'',''N'') NOT NULL DEFAULT ''P'' COMMENT ''P=persen, N=nominal Rp per unit''');
CALL top_add_col('tbl_disc_customer', 'tipe_part', 'enum(''P'',''N'') NOT NULL DEFAULT ''P''');
CALL top_add_col('tbl_disc_customer', 'wilayah', 'varchar(35) NOT NULL DEFAULT '''' COMMENT ''kosong = semua wilayah''');
ALTER TABLE tbl_disc_customer MODIFY disc_jasa decimal(14,2) NOT NULL DEFAULT 0, MODIFY disc_part decimal(14,2) NOT NULL DEFAULT 0;
CALL top_add_col('tbl_wh_disc_group', 'tipe', 'enum(''P'',''N'') NOT NULL DEFAULT ''P''');
CALL top_add_col('tbl_wh_disc_group', 'wilayah', 'varchar(35) NOT NULL DEFAULT ''''');
ALTER TABLE tbl_wh_disc_group MODIFY diskon decimal(14,2) NOT NULL DEFAULT 0;
CALL top_add_col('tbl_wh_disc_group_item', 'diskon', 'decimal(14,2) NULL DEFAULT NULL COMMENT ''kosong = ikut diskon group''');
CALL top_add_col('tbl_wh_disc_group_item', 'tipe', 'enum(''P'',''N'') NULL DEFAULT NULL');
CALL top_add_col('tbl_af_detail_estimasi_penawaran', 'diskon_tipe', 'enum(''P'',''N'') NOT NULL DEFAULT ''P''');
CALL top_add_col('tbl_af_detail_estimasi_penawaran', 'diskon_nilai', 'decimal(14,2) NOT NULL DEFAULT 0');
CALL top_add_col('tbl_wh_detail_estimasi_penawaran', 'diskon_tipe', 'enum(''P'',''N'') NOT NULL DEFAULT ''P''');
CALL top_add_col('tbl_wh_detail_estimasi_penawaran', 'diskon_nilai', 'decimal(14,2) NOT NULL DEFAULT 0');

-- 5. Customer tunggal: semua customer mengacu ke tbl_customer (After Sales).
--    tbl_wh_customer lama disimpan sebagai tbl_wh_customer_lama, diganti VIEW ke tbl_customer.
--    Kode yang bentrok (kode sama, nama beda) diberi kode baru & referensi gudang ikut diperbarui.
DROP PROCEDURE IF EXISTS top_satukan_customer;
DELIMITER $$
CREATE PROCEDURE top_satukan_customer()
BEGIN
  DECLARE selesai INT DEFAULT 0;
  -- MySQL 8: variabel diberi collation tabel (utf8mb4_general_ci) agar tidak bentrok dengan default utf8mb4_0900_ai_ci
  DECLARE v_kode VARCHAR(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
  DECLARE v_nama VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
  DECLARE v_alamat VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
  DECLARE v_kota VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
  DECLARE v_tlp VARCHAR(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
  DECLARE v_person VARCHAR(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
  DECLARE v_baru VARCHAR(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
  DECLARE v_n INT;
  DECLARE cur CURSOR FOR SELECT kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person FROM tbl_wh_customer;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET selesai = 1;
  IF (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_wh_customer' AND TABLE_TYPE = 'BASE TABLE') = 1 THEN
    DROP TEMPORARY TABLE IF EXISTS tmp_map_cus;
    CREATE TEMPORARY TABLE tmp_map_cus (lama VARCHAR(15) PRIMARY KEY, baru VARCHAR(15)) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    OPEN cur;
    baca: LOOP
      FETCH cur INTO v_kode, v_nama, v_alamat, v_kota, v_tlp, v_person;
      IF selesai = 1 THEN LEAVE baca; END IF;
      SET v_baru = (SELECT kode_cus FROM tbl_customer WHERE UPPER(TRIM(nama_cus)) COLLATE utf8mb4_general_ci = UPPER(TRIM(v_nama)) COLLATE utf8mb4_general_ci ORDER BY (kode_cus COLLATE utf8mb4_general_ci = v_kode COLLATE utf8mb4_general_ci) DESC LIMIT 1);
      IF v_baru IS NULL THEN
        IF (SELECT COUNT(*) FROM tbl_customer WHERE kode_cus COLLATE utf8mb4_general_ci = v_kode COLLATE utf8mb4_general_ci) = 0 THEN
          SET v_baru = v_kode;
        ELSE
          SET v_n = (SELECT IFNULL(MAX(CAST(SUBSTRING(kode_cus, 4) AS UNSIGNED)), 0) + 1 FROM tbl_customer WHERE kode_cus LIKE 'CS-%');
          SET v_baru = CONCAT('CS-', LPAD(v_n, 4, '0'));
        END IF;
        INSERT INTO tbl_customer (kode_cus, kode_nama, nama_cus, detail, alamat, kota, no_tlp, no_fax, tlp_person, kode_akun, nama_akun, status_akun, lawan_kode_akun, lawan_nama_akun)
        VALUES (v_baru, '', v_nama, 'Pindahan customer gudang', IFNULL(v_alamat, ''), IFNULL(v_kota, ''), IFNULL(v_tlp, ''), '', IFNULL(v_person, ''), '', '', '', '', '');
      END IF;
      IF v_baru COLLATE utf8mb4_general_ci <> v_kode COLLATE utf8mb4_general_ci THEN INSERT IGNORE INTO tmp_map_cus VALUES (v_kode, v_baru); END IF;
    END LOOP;
    CLOSE cur;
    UPDATE tbl_wh_estimasi_penawaran t JOIN tmp_map_cus m ON m.lama COLLATE utf8mb4_general_ci = t.id_customer COLLATE utf8mb4_general_ci SET t.id_customer = m.baru;
    UPDATE tbl_wh_part_keluar_po t JOIN tmp_map_cus m ON m.lama COLLATE utf8mb4_general_ci = t.kode_cus COLLATE utf8mb4_general_ci SET t.kode_cus = m.baru;
    UPDATE tbl_wh_po_masuk t JOIN tmp_map_cus m ON m.lama COLLATE utf8mb4_general_ci = t.customer COLLATE utf8mb4_general_ci SET t.customer = m.baru;
    RENAME TABLE tbl_wh_customer TO tbl_wh_customer_lama;
    DROP TEMPORARY TABLE IF EXISTS tmp_map_cus;
  END IF;
END$$
DELIMITER ;
CALL top_satukan_customer();
DROP PROCEDURE IF EXISTS top_satukan_customer;
CREATE OR REPLACE VIEW tbl_wh_customer AS
  SELECT id_cus AS id_customer, kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person FROM tbl_customer;

-- 6. Nama menu Management User yang baru (halaman Submenu digabung ke Struktur Menu)
UPDATE tbl_submenu SET nama_submenu = 'Struktur Menu', icon = 'fas fa-sitemap' WHERE link = 'menu';
UPDATE tbl_submenu SET is_active = 'N' WHERE link = 'submenu';
UPDATE tbl_submenu SET nama_submenu = 'Level & Hak Akses', icon = 'fas fa-user-shield' WHERE link = 'userlevel';
UPDATE tbl_submenu SET nama_submenu = 'Daftar Pengguna', icon = 'fas fa-users' WHERE link = 'user';

DROP PROCEDURE IF EXISTS top_add_col;

-- cek
SELECT COUNT(*) AS jumlah_customer FROM tbl_customer;
SELECT id_menu, nama_menu FROM tbl_menu ORDER BY urutan;
-- selesai v8
