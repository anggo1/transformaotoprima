-- ============================================================================
--  TOP ERP v9 - Penjualan Unit & Laporan Penjualan Sales (posting otomatis ke akuntansi)
--  Jalankan setelah migrasi_v8. Aman dijalankan berulang. (Tabel & menu juga dibuat otomatis
--  saat menu Penjualan Unit pertama kali dibuka.)
-- ============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_mk_penjualan (
  id int NOT NULL AUTO_INCREMENT, no_spk varchar(30) NOT NULL, tgl_spk date NOT NULL, id_spk int NULL DEFAULT NULL, chasis_id int NULL DEFAULT NULL,
  kode_cus varchar(15) NOT NULL DEFAULT '', nama_konsumen varchar(150) NOT NULL, npwp varchar(30) NOT NULL DEFAULT '', wilayah varchar(35) NOT NULL DEFAULT '',
  id_sales varchar(15) NOT NULL DEFAULT '', nama_sales varchar(60) NOT NULL DEFAULT '',
  tipe_kendaraan varchar(150) NOT NULL DEFAULT '', no_rangka varchar(50) NOT NULL DEFAULT '', no_mesin varchar(50) NOT NULL DEFAULT '', thn_produksi varchar(5) NOT NULL DEFAULT '', warna varchar(30) NOT NULL DEFAULT '',
  cara_bayar enum('TUNAI','KREDIT') NOT NULL DEFAULT 'TUNAI', leasing varchar(100) NOT NULL DEFAULT '', tenor int NULL DEFAULT NULL,
  harga_otr decimal(16,2) NOT NULL DEFAULT 0, diskon decimal(16,2) NOT NULL DEFAULT 0, bbn decimal(16,2) NOT NULL DEFAULT 0,
  termasuk_ppn enum('Y','N') NOT NULL DEFAULT 'Y', ppn_persen decimal(5,2) NOT NULL DEFAULT 11,
  nama_mediator varchar(100) NOT NULL DEFAULT '', fee_mediator decimal(16,2) NOT NULL DEFAULT 0, komisi_sales decimal(16,2) NOT NULL DEFAULT 0,
  tgl_est_dp date NULL DEFAULT NULL, tgl_est_lunas date NULL DEFAULT NULL, tgl_serah date NULL DEFAULT NULL,
  status enum('AKTIF','BATAL') NOT NULL DEFAULT 'AKTIF', id_faktur int NULL DEFAULT NULL, ref_fee varchar(20) NOT NULL DEFAULT '',
  keterangan varchar(255) NOT NULL DEFAULT '', dibuat_oleh varchar(50) NOT NULL DEFAULT '', dibuat_pada datetime NULL DEFAULT NULL, diubah_pada datetime NULL DEFAULT NULL,
  PRIMARY KEY (id), UNIQUE KEY uk_mkp_spk (no_spk), KEY idx_mkp_tgl (tgl_spk), KEY idx_mkp_sales (nama_sales), KEY idx_mkp_rangka (no_rangka)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS tbl_mk_penjualan_bayar (
  id int NOT NULL AUTO_INCREMENT, id_penjualan int NOT NULL, tanggal date NOT NULL,
  jenis enum('TJ','DP','ANGSURAN_DP','PELUNASAN','LEASING','LAINNYA') NOT NULL DEFAULT 'DP', angsuran_ke int NULL DEFAULT NULL,
  jumlah decimal(16,2) NOT NULL DEFAULT 0, metode varchar(20) NOT NULL DEFAULT 'TRANSFER', kode_akun_kas varchar(25) NOT NULL DEFAULT '',
  no_bukti varchar(50) NOT NULL DEFAULT '', keterangan varchar(255) NOT NULL DEFAULT '', id_pelunasan int NULL DEFAULT NULL,
  dibuat_oleh varchar(50) NOT NULL DEFAULT '', dibuat_pada datetime NULL DEFAULT NULL,
  PRIMARY KEY (id), KEY idx_mkb_pj (id_penjualan), KEY idx_mkb_tgl (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Akun (pendapatan penjualan unit, titipan BBN, beban & hutang fee) dibuat otomatis saat menu Penjualan Unit
-- pertama kali dibuka: dicari menurut nama, bila belum ada dibuat dengan kode yang masih kosong, lalu disimpan
-- di pengaturan akuntansi (tbl_acc_setting: mk_akun_*). Bisa diganti kapan saja.

-- menu di bawah Marketing Sales, hak akses disalin dari List SPK
INSERT INTO tbl_submenu (nama_submenu, link, icon, id_menu, is_active, urutan)
SELECT x.n, x.l, x.i, r.id_menu, 'Y', x.u FROM (SELECT 'Penjualan Unit' n, 'PenjualanUnit' l, 'fas fa-cash-register' i, 6 u
  UNION ALL SELECT 'Laporan Penjualan Sales', 'LaporanSales', 'fas fa-file-invoice-dollar', 7) x
JOIN (SELECT id_menu FROM tbl_submenu WHERE link IN ('ListSpk','Chasis') ORDER BY FIELD(link,'ListSpk','Chasis') LIMIT 1) r
WHERE NOT EXISTS (SELECT 1 FROM tbl_submenu s WHERE s.link = x.l COLLATE utf8mb4_general_ci);

INSERT INTO tbl_akses_submenu (id_level, id_submenu, view_level, add_level, edit_level, delete_level, print_level, upload_level)
SELECT a.id_level, s.id_submenu, a.view_level, a.add_level, a.edit_level, a.delete_level, a.print_level, a.upload_level
FROM tbl_submenu s
JOIN (SELECT id_submenu FROM tbl_submenu WHERE link IN ('ListSpk','Chasis') ORDER BY FIELD(link,'ListSpk','Chasis') LIMIT 1) r
JOIN tbl_akses_submenu a ON a.id_submenu = r.id_submenu
WHERE s.link IN ('PenjualanUnit','LaporanSales')
  AND NOT EXISTS (SELECT 1 FROM tbl_akses_submenu b WHERE b.id_level = a.id_level AND b.id_submenu = s.id_submenu);

SELECT id_submenu, nama_submenu, link, id_menu FROM tbl_submenu WHERE link IN ('PenjualanUnit','LaporanSales');
-- selesai v9
