<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Penjualan unit kendaraan (per SPK) + pembayaran (tanda jadi, DP, angsuran DP, pelunasan, pencairan leasing).
 * Sumber data Laporan Penjualan Sales bulanan dan posting otomatis ke akuntansi (faktur piutang + penerimaan).
 *
 * Perhitungan per unit:
 *   Harga netto     = Harga jual (OTR) - Diskon
 *   Off the road    = Harga netto - BBN (BBN = titipan biro jasa, bukan objek PPN)
 *   DPP / PPN       = Off the road dipisah PPN (harga termasuk PPN) atau ditambah PPN (harga belum termasuk PPN)
 *   Total tagihan   = DPP + PPN + BBN
 *   Sisa piutang    = Total tagihan - pembayaran
 */
class Mod_penjualan_unit extends CI_Model
{
    public static $BAYAR = array('TJ' => 'Tanda jadi', 'DP' => 'DP', 'ANGSURAN_DP' => 'Angsuran DP', 'PELUNASAN' => 'Pelunasan', 'LEASING' => 'Pencairan leasing', 'LAINNYA' => 'Lainnya');
    public static $SETTING = array(
        'mk_akun_pendapatan' => array('Pendapatan penjualan unit', '50.00.01'),
        'mk_akun_bbn'        => array('Titipan BBN / biro jasa', '40.02.07'),
        'mk_akun_beban_fee'  => array('Beban fee mediator & komisi sales', '70.17.00'),
        'mk_akun_hutang_fee' => array('Hutang fee mediator & komisi', '40.03.00'),
        'mk_akun_kas'        => array('Kas / bank penerimaan (default)', '10.03.01'),
    );
    public $error = '';

    public function __construct()
    {
        parent::__construct();
        $this->skema();
    }

    /* ======================= skema ======================= */
    public function skema()
    {
        if ($this->session && $this->session->userdata('skema_mk_v9') === 'ok') return;
        $db = $this->db; $d = $db->db_debug; $db->db_debug = false;
        $t = "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        $db->query("CREATE TABLE IF NOT EXISTS tbl_mk_penjualan (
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
            PRIMARY KEY (id), UNIQUE KEY uk_mkp_spk (no_spk), KEY idx_mkp_tgl (tgl_spk), KEY idx_mkp_sales (nama_sales), KEY idx_mkp_rangka (no_rangka)) $t");
        $db->query("CREATE TABLE IF NOT EXISTS tbl_mk_penjualan_bayar (
            id int NOT NULL AUTO_INCREMENT, id_penjualan int NOT NULL, tanggal date NOT NULL,
            jenis enum('TJ','DP','ANGSURAN_DP','PELUNASAN','LEASING','LAINNYA') NOT NULL DEFAULT 'DP', angsuran_ke int NULL DEFAULT NULL,
            jumlah decimal(16,2) NOT NULL DEFAULT 0, metode varchar(20) NOT NULL DEFAULT 'TRANSFER', kode_akun_kas varchar(25) NOT NULL DEFAULT '',
            no_bukti varchar(50) NOT NULL DEFAULT '', keterangan varchar(255) NOT NULL DEFAULT '', id_pelunasan int NULL DEFAULT NULL,
            dibuat_oleh varchar(50) NOT NULL DEFAULT '', dibuat_pada datetime NULL DEFAULT NULL,
            PRIMARY KEY (id), KEY idx_mkb_pj (id_penjualan), KEY idx_mkb_tgl (tanggal)) $t");
        // akun modul: cari menurut nama; bila belum ada dibuat dengan kode kosong pertama; kode disimpan di pengaturan akuntansi
        if ($db->table_exists('tbl_acc_akun') && $db->table_exists('tbl_acc_setting')) {
            $akun = array(
                'mk_akun_pendapatan' => array('PENDAPATAN PENJUALAN UNIT KENDARAAN', 'PENDAPATAN', 'K', array('413', '414', '415', '4130', '4101')),
                'mk_akun_bbn'        => array('TITIPAN BBN / BIRO JASA', 'LIAB_PENDEK', 'K', array('215', '217', '2150', '2197')),
                'mk_akun_hutang_fee' => array('HUTANG FEE MEDIATOR & KOMISI', 'LIAB_PENDEK', 'K', array('216', '218', '2160', '2198')),
                'mk_akun_beban_fee'  => array('BIAYA FEE MEDIATOR & KOMISI PENJUALAN', 'BEBAN', 'D', array('526', '528', '529', '5260', '5290')),
            );
            foreach ($akun as $kunci => $a) {
                if ($db->where('kunci', $kunci)->count_all_results('tbl_acc_setting')) continue;
                // daftar akun TOP (v15): pakai akun yang sudah ada di daftar akun, jangan buat akun baru
                $pilih = self::$SETTING[$kunci][1];
                if ($db->where('kode_akun', $pilih)->where('is_active <>', 'N')->count_all_results('tbl_acc_akun')) {
                    $db->insert('tbl_acc_setting', array('kunci' => $kunci, 'nilai' => $pilih));
                    continue;
                }
                $ada = $db->select('kode_akun')->where('UPPER(nama_akun)', $a[0])->get('tbl_acc_akun', 1)->row();
                $kode = $ada ? $ada->kode_akun : null;
                if ( ! $kode) foreach ($a[3] as $k) if ( ! $db->where('kode_akun', $k)->count_all_results('tbl_acc_akun')) { $kode = $k; break; }
                if ( ! $kode) continue;
                if ( ! $ada) $db->insert('tbl_acc_akun', array('kode_akun' => $kode, 'nama_akun' => $a[0], 'kategori' => $a[1], 'saldo_normal' => $a[2], 'is_active' => 'Y',
                    'keterangan' => 'Dibuat modul Penjualan Unit', 'kelompok' => '', 'type_akun' => '', 'jenis_beban' => ''));
                $db->insert('tbl_acc_setting', array('kunci' => $kunci, 'nilai' => $kode));
            }
            if ( ! $db->where('kunci', 'mk_akun_kas')->count_all_results('tbl_acc_setting')) {
                $kas = $db->select('kode_akun')->where('kategori', 'KAS_BANK')->where('is_active <>', 'N')->order_by("kode_akun = '10.03.01' DESC, nama_akun LIKE '%BANK%' DESC, nama_akun LIKE 'BCA%' DESC, kode_akun", '', false)->get('tbl_acc_akun', 1)->row();
                if ($kas) $db->insert('tbl_acc_setting', array('kunci' => 'mk_akun_kas', 'nilai' => $kas->kode_akun));
            }
        }
        // menu Marketing Sales (hak akses disalin dari List SPK / Stock Chasis)
        if ($db->table_exists('tbl_submenu')) {
            $ref = $db->query("SELECT id_submenu, id_menu FROM tbl_submenu WHERE link IN ('ListSpk','Chasis','ChasisRetail') ORDER BY FIELD(link,'ListSpk','Chasis','ChasisRetail') LIMIT 1")->row();
            if ($ref) foreach (array(array('Penjualan Unit', 'PenjualanUnit', 'fas fa-cash-register', 6), array('Laporan Penjualan Sales', 'LaporanSales', 'fas fa-file-invoice-dollar', 7)) as $m) {
                if ($db->where('link', $m[1])->count_all_results('tbl_submenu')) continue;
                $db->insert('tbl_submenu', array('nama_submenu' => $m[0], 'link' => $m[1], 'icon' => $m[2], 'id_menu' => $ref->id_menu, 'is_active' => 'Y', 'urutan' => $m[3]));
                $baru = $db->insert_id();
                $db->query("INSERT INTO tbl_akses_submenu (id_level, id_submenu, view_level, add_level, edit_level, delete_level, print_level, upload_level)
                    SELECT id_level, ?, view_level, add_level, edit_level, delete_level, print_level, upload_level FROM tbl_akses_submenu WHERE id_submenu = ?", array($baru, $ref->id_submenu));
            }
            if ($this->session) $this->session->unset_userdata(array('menu_cache', 'menu_cache_level', 'menu_cache_time'));
        }
        $db->db_debug = $d; $db->data_cache = array();
        if ($this->session && $db->table_exists('tbl_mk_penjualan_bayar')) $this->session->set_userdata('skema_mk_v9', 'ok');
    }

    /* ======================= perhitungan ======================= */
    /** lengkapi satu baris penjualan dengan angka turunan; $bayar = daftar pembayaran (sudah difilter tanggal bila perlu) */
    public static function hitung($r, array $bayar = array(), $per = null)
    {
        $otr = (float) $r->harga_otr; $disk = (float) $r->diskon; $bbn = (float) $r->bbn; $p = (float) $r->ppn_persen / 100;
        $r->netto = $otr - $disk;
        $off = $r->netto - $bbn;
        if ($r->termasuk_ppn === 'Y') { $r->dpp = $p > 0 ? round($off / (1 + $p)) : $off; $r->ppn = $off - $r->dpp; }
        else { $r->dpp = $off; $r->ppn = round($off * $p); }
        $r->tagihan = $r->dpp + $r->ppn + $bbn;
        $r->tj = $r->dp = $r->leasing_cair = $r->pelunasan = $r->lain = 0.0; $r->diterima = 0.0; $r->bayar_terakhir = null; $r->n_bayar = 0;
        foreach ($bayar as $b) {
            if ($per && $b->tanggal > $per) continue;
            $j = (float) $b->jumlah; $r->diterima += $j; $r->n_bayar++;
            if ($b->jenis === 'TJ') $r->tj += $j; elseif ($b->jenis === 'DP' || $b->jenis === 'ANGSURAN_DP') $r->dp += $j;
            elseif ($b->jenis === 'LEASING') $r->leasing_cair += $j; elseif ($b->jenis === 'PELUNASAN') $r->pelunasan += $j; else $r->lain += $j;
            if ( ! $r->bayar_terakhir || $b->tanggal > $r->bayar_terakhir) $r->bayar_terakhir = $b->tanggal;
        }
        $r->sisa = round($r->tagihan - $r->diterima, 2);
        $hari = $per ?: date('Y-m-d');
        $r->umur = (int) floor((strtotime($hari) - strtotime($r->tgl_spk)) / 86400);
        $r->telat = $r->sisa > 0.5 && $r->tgl_est_lunas && $r->tgl_est_lunas < $hari ? (int) floor((strtotime($hari) - strtotime($r->tgl_est_lunas)) / 86400) : 0;
        if ($r->status === 'BATAL') $r->status_bayar = 'BATAL';
        elseif ($r->sisa <= 0.5) $r->status_bayar = $r->sisa < -0.5 ? 'LEBIH BAYAR' : 'LUNAS';
        elseif ($r->diterima > 0) $r->status_bayar = $r->cara_bayar === 'KREDIT' && $r->leasing_cair <= 0 ? 'TUNGGU LEASING' : 'SEBAGIAN';
        else $r->status_bayar = 'BELUM BAYAR';
        $r->biaya_jual = (float) $r->fee_mediator + (float) $r->komisi_sales;
        return $r;
    }

    public function bayar_per($ids)
    {
        $o = array();
        if ( ! $ids) return $o;
        foreach (array_chunk(array_values(array_unique($ids)), 500) as $c)
            foreach ($this->db->where_in('id_penjualan', $c)->order_by('tanggal')->order_by('id')->get('tbl_mk_penjualan_bayar')->result() as $b) $o[$b->id_penjualan][] = $b;
        return $o;
    }

    /** daftar penjualan + angka turunan. $f: dari, sampai (tgl_spk), wilayah (array/str), sales, status_bayar, cari, per (tanggal posisi piutang) */
    public function daftar(array $f = array())
    {
        $db = $this->db->from('tbl_mk_penjualan p');
        if ( ! empty($f['dari'])) $db->where('p.tgl_spk >=', $f['dari']);
        if ( ! empty($f['sampai'])) $db->where('p.tgl_spk <=', $f['sampai']);
        if (isset($f['wilayah']) && $f['wilayah'] !== null) { $w = (array) $f['wilayah']; if ($w) $db->where_in('p.wilayah', $w); else $db->where('1 = 0', null, false); }
        if ( ! empty($f['sales'])) $db->where('p.nama_sales', $f['sales']);
        if ( ! empty($f['aktif'])) $db->where('p.status', 'AKTIF');
        if ( ! empty($f['cari'])) $db->group_start()->like('p.no_spk', $f['cari'])->or_like('p.nama_konsumen', $f['cari'])->or_like('p.no_rangka', $f['cari'])->or_like('p.tipe_kendaraan', $f['cari'])->group_end();
        $rows = $db->order_by('p.tgl_spk', 'DESC')->order_by('p.id', 'DESC')->get()->result();
        $byr = $this->bayar_per(array_map(function ($r) { return $r->id; }, $rows));
        $out = array();
        foreach ($rows as $r) {
            self::hitung($r, $byr[$r->id] ?? array(), $f['per'] ?? null);
            if ( ! empty($f['status_bayar']) && $r->status_bayar !== $f['status_bayar']) continue;
            $out[] = $r;
        }
        return $out;
    }

    public function get($id)
    {
        $r = $this->db->get_where('tbl_mk_penjualan', array('id' => (int) $id))->row();
        if ( ! $r) return null;
        $r->bayar = $this->db->order_by('tanggal')->order_by('id')->get_where('tbl_mk_penjualan_bayar', array('id_penjualan' => $r->id))->result();
        return self::hitung($r, $r->bayar);
    }

    /* ======================= simpan ======================= */
    private function gagal($p) { $this->error = $p; $this->db->trans_rollback(); return false; }

    private static function angka($v)
    {
        if (is_int($v) || is_float($v)) return (float) $v;
        $v = trim(str_ireplace('rp', '', (string) $v));
        if ($v === '') return 0.0;
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $v)) $v = str_replace(array('.', ','), array('', '.'), $v);
        elseif (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $v)) $v = str_replace(',', '', $v);
        else $v = str_replace(',', '.', $v);
        return (float) $v;
    }

    public function simpan(array $p, $user)
    {
        $this->error = '';
        $id = (int) ($p['id'] ?? 0);
        $lama = $id ? $this->db->get_where('tbl_mk_penjualan', array('id' => $id))->row() : null;
        if ($id && ! $lama) return $this->gagal('Data penjualan tidak ditemukan.');
        $g = function ($k, $max = 255) use ($p) { return mb_substr(trim((string) ($p[$k] ?? '')), 0, $max); };
        $row = array(
            'no_spk' => $g('no_spk', 30), 'tgl_spk' => tgl_sql($g('tgl_spk')) ?: null, 'kode_cus' => $g('kode_cus', 15), 'nama_konsumen' => $g('nama_konsumen', 150),
            'npwp' => $g('npwp', 30), 'wilayah' => $g('wilayah', 35), 'id_sales' => $g('id_sales', 15), 'nama_sales' => strtoupper($g('nama_sales', 60)),
            'tipe_kendaraan' => $g('tipe_kendaraan', 150), 'no_rangka' => strtoupper($g('no_rangka', 50)), 'no_mesin' => strtoupper($g('no_mesin', 50)),
            'thn_produksi' => $g('thn_produksi', 5), 'warna' => $g('warna', 30),
            'cara_bayar' => $g('cara_bayar') === 'KREDIT' ? 'KREDIT' : 'TUNAI', 'leasing' => $g('leasing', 100), 'tenor' => (int) ($p['tenor'] ?? 0) ?: null,
            'harga_otr' => self::angka($p['harga_otr'] ?? 0), 'diskon' => self::angka($p['diskon'] ?? 0), 'bbn' => self::angka($p['bbn'] ?? 0),
            'termasuk_ppn' => ($p['termasuk_ppn'] ?? 'Y') === 'N' ? 'N' : 'Y', 'ppn_persen' => max(0, min(100, self::angka($p['ppn_persen'] ?? 11))),
            'nama_mediator' => $g('nama_mediator', 100), 'fee_mediator' => self::angka($p['fee_mediator'] ?? 0), 'komisi_sales' => self::angka($p['komisi_sales'] ?? 0),
            'tgl_est_dp' => tgl_sql($g('tgl_est_dp')) ?: null, 'tgl_est_lunas' => tgl_sql($g('tgl_est_lunas')) ?: null, 'tgl_serah' => tgl_sql($g('tgl_serah')) ?: null,
            'keterangan' => $g('keterangan', 255), 'chasis_id' => (int) ($p['chasis_id'] ?? 0) ?: null, 'id_spk' => (int) ($p['id_spk'] ?? 0) ?: null,
            'diubah_pada' => date('Y-m-d H:i:s'),
        );
        if ($row['cara_bayar'] === 'TUNAI') { $row['leasing'] = ''; $row['tenor'] = null; }
        $e = array();
        if ($row['no_spk'] === '') $e[] = 'No. SPK wajib diisi.';
        if ( ! $row['tgl_spk']) $e[] = 'Tanggal SPK wajib diisi.';
        if ($row['nama_konsumen'] === '') $e[] = 'Nama konsumen wajib diisi.';
        if ($row['tipe_kendaraan'] === '') $e[] = 'Tipe kendaraan wajib diisi.';
        if ($row['harga_otr'] <= 0) $e[] = 'Harga jual harus lebih dari 0.';
        if ($row['diskon'] < 0 || $row['bbn'] < 0 || $row['fee_mediator'] < 0 || $row['komisi_sales'] < 0) $e[] = 'Nilai tidak boleh negatif.';
        if ($row['diskon'] + $row['bbn'] >= $row['harga_otr']) $e[] = 'Diskon + BBN tidak boleh melebihi harga jual.';
        if ($row['cara_bayar'] === 'KREDIT' && $row['leasing'] === '') $e[] = 'Nama leasing wajib untuk pembayaran kredit.';
        if ($row['no_spk'] !== '' && $this->db->where('no_spk', $row['no_spk'])->where('id !=', $id)->count_all_results('tbl_mk_penjualan')) $e[] = 'No. SPK ' . $row['no_spk'] . ' sudah tercatat.';
        if ($row['no_rangka'] !== '' && $this->db->where('no_rangka', $row['no_rangka'])->where('id !=', $id)->where('status', 'AKTIF')->count_all_results('tbl_mk_penjualan')) $e[] = 'No. rangka ' . $row['no_rangka'] . ' sudah terjual di SPK lain.';
        if ($e) return $this->gagal(implode(' ', $e));
        if ($lama && $lama->id_faktur) {
            // sudah diposting: angka yang mempengaruhi jurnal tidak boleh berubah
            foreach (array('harga_otr', 'diskon', 'bbn', 'termasuk_ppn', 'ppn_persen', 'fee_mediator', 'komisi_sales', 'tgl_spk', 'nama_konsumen') as $k)
                if ((string) $lama->$k != (string) $row[$k] && ! (is_numeric($lama->$k) && (float) $lama->$k == (float) $row[$k]))
                    return $this->gagal('Penjualan ini sudah diposting ke akuntansi. Batalkan posting terlebih dahulu untuk mengubah harga, diskon, BBN, PPN, fee, tanggal atau konsumen.');
        }
        if ($id) $this->db->where('id', $id)->update('tbl_mk_penjualan', $row);
        else { $this->db->insert('tbl_mk_penjualan', $row + array('dibuat_oleh' => $user, 'dibuat_pada' => date('Y-m-d H:i:s'))); $id = (int) $this->db->insert_id(); }
        return $id;
    }

    public function batal($id, $alasan)
    {
        $r = $this->get($id);
        if ( ! $r) return $this->gagal('Data tidak ditemukan.');
        if ($r->id_faktur) return $this->gagal('Batalkan posting akuntansi terlebih dahulu.');
        if ($r->bayar) return $this->gagal('Masih ada ' . count($r->bayar) . ' pembayaran. Hapus / refund pembayarannya terlebih dahulu.');
        $this->db->where('id', $r->id)->update('tbl_mk_penjualan', array('status' => 'BATAL', 'keterangan' => mb_substr(trim('BATAL: ' . $alasan . ' | ' . $r->keterangan), 0, 255), 'diubah_pada' => date('Y-m-d H:i:s')));
        return true;
    }

    public function hapus($id)
    {
        $r = $this->get($id);
        if ( ! $r) return $this->gagal('Data tidak ditemukan.');
        if ($r->id_faktur) return $this->gagal('Batalkan posting akuntansi terlebih dahulu.');
        if ($r->bayar) return $this->gagal('Masih ada pembayaran. Hapus pembayarannya terlebih dahulu.');
        $this->db->delete('tbl_mk_penjualan', array('id' => $r->id));
        return true;
    }

    public function bayar_simpan(array $p, $user)
    {
        $this->error = '';
        $r = $this->get((int) ($p['id_penjualan'] ?? 0));
        if ( ! $r || $r->status !== 'AKTIF') return $this->gagal('Penjualan tidak ditemukan / sudah batal.');
        $jenis = isset(self::$BAYAR[$p['jenis'] ?? '']) ? $p['jenis'] : 'DP';
        $tgl = tgl_sql((string) ($p['tanggal'] ?? ''));
        $jml = self::angka($p['jumlah'] ?? 0);
        if ( ! $tgl) return $this->gagal('Tanggal pembayaran wajib diisi.');
        if ($tgl < $r->tgl_spk) return $this->gagal('Tanggal pembayaran tidak boleh sebelum tanggal SPK (' . date('d/m/Y', strtotime($r->tgl_spk)) . ').');
        if ($jml <= 0) return $this->gagal('Jumlah pembayaran harus lebih dari 0.');
        if ($jml - $r->sisa > 0.5) return $this->gagal('Jumlah melebihi sisa tagihan (Rp ' . number_format($r->sisa, 0, ',', '.') . ').');
        $ke = null;
        if ($jenis === 'ANGSURAN_DP') { $ke = 1; foreach ($r->bayar as $b) if ($b->jenis === 'ANGSURAN_DP') $ke++; }
        $row = array('id_penjualan' => $r->id, 'tanggal' => $tgl, 'jenis' => $jenis, 'angsuran_ke' => $ke, 'jumlah' => $jml,
            'metode' => mb_substr(strtoupper(trim((string) ($p['metode'] ?? 'TRANSFER'))), 0, 20), 'kode_akun_kas' => mb_substr(trim((string) ($p['kode_akun_kas'] ?? '')), 0, 25),
            'no_bukti' => mb_substr(trim((string) ($p['no_bukti'] ?? '')), 0, 50), 'keterangan' => mb_substr(trim((string) ($p['keterangan'] ?? '')), 0, 255),
            'dibuat_oleh' => $user, 'dibuat_pada' => date('Y-m-d H:i:s'));
        $this->db->insert('tbl_mk_penjualan_bayar', $row);
        $idb = (int) $this->db->insert_id();
        if ($r->id_faktur) {
            // penjualan sudah diposting: penerimaan langsung dijurnal
            if ( ! $this->posting_bayar($idb)) { $err = $this->error; $this->db->delete('tbl_mk_penjualan_bayar', array('id' => $idb)); return $this->gagal('Pembayaran tidak disimpan: ' . $err); }
        }
        return $idb;
    }

    public function bayar_hapus($idb)
    {
        $b = $this->db->get_where('tbl_mk_penjualan_bayar', array('id' => (int) $idb))->row();
        if ( ! $b) return $this->gagal('Pembayaran tidak ditemukan.');
        if ($b->id_pelunasan) {
            $this->load->model('accounting/Mod_acctrx');
            if ( ! $this->Mod_acctrx->pelunasan_hapus($b->id_pelunasan, 'AR')) return $this->gagal($this->Mod_acctrx->error ?: 'Gagal membatalkan jurnal penerimaan.');
        }
        $this->db->delete('tbl_mk_penjualan_bayar', array('id' => $b->id));
        return true;
    }

    /* ======================= akuntansi ======================= */
    public function setting()
    {
        $this->load->library('akuntansi');
        $o = array();
        foreach (self::$SETTING as $k => $v) $o[$k] = (string) $this->akuntansi->setting($k, $v[1]);
        return $o;
    }

    /** posting satu penjualan: faktur piutang (DPP, PPN, titipan BBN) + jurnal fee/komisi */
    public function posting($id)
    {
        $this->error = '';
        $this->load->library('akuntansi');
        $r = $this->get($id);
        if ( ! $r || $r->status !== 'AKTIF') return $this->gagal('Penjualan tidak ditemukan / batal.');
        if ($r->id_faktur) return true;
        $s = $this->setting(); $A = $this->akuntansi;
        $piutang = $A->akun($A->setting('akun_piutang', '10.08.21'));
        $pend = $A->akun($s['mk_akun_pendapatan']); $akBbn = $A->akun($s['mk_akun_bbn']);
        $ppnAk = $r->ppn > 0 ? $A->akun($A->setting('akun_ppn_keluaran')) : null;
        if ( ! $piutang) return $this->gagal('Akun piutang belum diatur (Tutup Buku & Preferensi).');
        if ( ! $pend) return $this->gagal('Akun pendapatan penjualan unit belum diatur.');
        if ($r->bbn > 0 && ! $akBbn) return $this->gagal('Akun titipan BBN belum diatur.');
        if ($r->ppn > 0 && ! $ppnAk) return $this->gagal('Akun PPN Keluaran belum diatur.');
        $tgl = $r->tgl_serah ?: $r->tgl_spk;
        $this->db->trans_begin();
        $no = $A->nomor_baru('tbl_acc_faktur', 'no_faktur', 'INV', $tgl);
        $ket = 'Penjualan unit ' . $r->tipe_kendaraan . ($r->no_rangka ? ' / ' . $r->no_rangka : '') . ' - SPK ' . $r->no_spk;
        $this->db->insert('tbl_acc_faktur', array('jenis' => 'AR', 'no_faktur' => $no, 'no_referensi' => mb_substr('SPK ' . $r->no_spk, 0, 50), 'no_faktur_pajak' => '',
            'tanggal' => $tgl, 'jatuh_tempo' => $r->tgl_est_lunas && $r->tgl_est_lunas >= $tgl ? $r->tgl_est_lunas : $tgl, 'kontak' => mb_substr($r->nama_konsumen, 0, 100),
            'kode_akun_ar_ap' => $piutang->kode_akun, 'keterangan' => mb_substr($ket . ($r->bbn > 0 ? ' (termasuk titipan BBN Rp ' . number_format($r->bbn, 0, ',', '.') . ')' : ''), 0, 255),
            'subtotal' => $r->dpp, 'diskon' => 0, 'ppn_persen' => $r->ppn > 0 ? $r->ppn_persen : 0, 'ppn' => $r->ppn, 'total' => $r->tagihan, 'terbayar' => 0, 'status' => 'BELUM',
            'user' => (string) $this->session->userdata('full_name'), 'created_at' => date('Y-m-d H:i:s')));
        $idf = (int) $this->db->insert_id();
        $this->db->insert('tbl_acc_faktur_detail', array('id_faktur' => $idf, 'kode_akun' => $pend->kode_akun, 'keterangan' => mb_substr($ket, 0, 255), 'qty' => 1, 'harga' => $r->dpp, 'jumlah' => $r->dpp));
        if ($r->bbn > 0) $this->db->insert('tbl_acc_faktur_detail', array('id_faktur' => $idf, 'kode_akun' => $akBbn->kode_akun, 'keterangan' => 'Titipan BBN / biro jasa (tanpa PPN)', 'qty' => 1, 'harga' => $r->bbn, 'jumlah' => $r->bbn));
        $jl = array(array('kode_akun' => $piutang->kode_akun, 'debit' => $r->tagihan, 'keterangan' => $ket),
            array('kode_akun' => $pend->kode_akun, 'kredit' => $r->dpp, 'keterangan' => $ket));
        if ($r->ppn > 0) $jl[] = array('kode_akun' => $ppnAk->kode_akun, 'kredit' => $r->ppn, 'keterangan' => 'PPN ' . $no);
        if ($r->bbn > 0) $jl[] = array('kode_akun' => $akBbn->kode_akun, 'kredit' => $r->bbn, 'keterangan' => 'Titipan BBN SPK ' . $r->no_spk);
        $ref = $A->posting('FJ', $tgl, 'Penjualan ' . $r->nama_konsumen . ' ' . $no, $jl, $idf, $no);
        if ( ! $ref) return $this->gagal($A->error);
        $this->db->where('id', $idf)->update('tbl_acc_faktur', array('no_ref_jurnal' => $ref));
        $refFee = '';
        if ($r->biaya_jual > 0) {
            $beban = $A->akun($s['mk_akun_beban_fee']); $hut = $A->akun($s['mk_akun_hutang_fee']);
            if ( ! $beban || ! $hut) return $this->gagal('Akun beban / hutang fee mediator belum diatur.');
            $refFee = $A->posting('MKF', $tgl, 'Fee mediator & komisi SPK ' . $r->no_spk, array(
                array('kode_akun' => $beban->kode_akun, 'debit' => $r->biaya_jual, 'keterangan' => trim('Fee ' . $r->nama_mediator . ' ' . number_format((float) $r->fee_mediator, 0, ',', '.') . ' + komisi sales ' . $r->nama_sales . ' ' . number_format((float) $r->komisi_sales, 0, ',', '.'))),
                array('kode_akun' => $hut->kode_akun, 'kredit' => $r->biaya_jual)), $r->id, 'SPK ' . $r->no_spk);
            if ( ! $refFee) return $this->gagal($A->error);
        }
        $this->db->where('id', $r->id)->update('tbl_mk_penjualan', array('id_faktur' => $idf, 'ref_fee' => (string) $refFee));
        if ($this->db->trans_status() === false) return $this->gagal('Gagal menyimpan posting.');
        $this->db->trans_commit();
        // penerimaan yang sudah ada ikut diposting
        foreach ($r->bayar as $b) if ( ! $b->id_pelunasan && ! $this->posting_bayar($b->id)) return false;
        return true;
    }

    /** posting satu pembayaran sebagai penerimaan piutang (memakai modul Piutang) */
    public function posting_bayar($idb)
    {
        $b = $this->db->get_where('tbl_mk_penjualan_bayar', array('id' => (int) $idb))->row();
        if ( ! $b) return $this->gagal('Pembayaran tidak ditemukan.');
        if ($b->id_pelunasan) return true;
        $r = $this->db->get_where('tbl_mk_penjualan', array('id' => $b->id_penjualan))->row();
        if ( ! $r || ! $r->id_faktur) return $this->gagal('Penjualan belum diposting.');
        $this->load->model('accounting/Mod_acctrx');
        $s = $this->setting();
        $f = $this->db->get_where('tbl_acc_faktur', array('id' => $r->id_faktur))->row();
        $tgl = $f && $b->tanggal < $f->tanggal ? $f->tanggal : $b->tanggal; // uang muka sebelum serah terima diakui di tanggal faktur
        $idp = $this->Mod_acctrx->pelunasan_simpan($r->id_faktur, 'AR', array('tanggal' => $tgl, 'kode_akun_kas' => $b->kode_akun_kas ?: $s['mk_akun_kas'],
            'jumlah' => $b->jumlah, 'keterangan' => mb_substr(self::$BAYAR[$b->jenis] . ($b->angsuran_ke ? ' ke-' . $b->angsuran_ke : '') . ' SPK ' . $r->no_spk . ($b->no_bukti ? ' / ' . $b->no_bukti : ''), 0, 255)));
        if ( ! $idp) return $this->gagal($this->Mod_acctrx->error);
        $this->db->where('id', $b->id)->update('tbl_mk_penjualan_bayar', array('id_pelunasan' => $idp));
        return true;
    }

    /** batalkan posting satu penjualan (penerimaan, faktur, jurnal fee) */
    public function batal_posting($id)
    {
        $this->error = '';
        $this->load->library('akuntansi'); $this->load->model('accounting/Mod_acctrx');
        $r = $this->get($id);
        if ( ! $r || ! $r->id_faktur) return $this->gagal('Penjualan belum diposting.');
        foreach ($r->bayar as $b) if ($b->id_pelunasan) {
            if ( ! $this->Mod_acctrx->pelunasan_hapus($b->id_pelunasan, 'AR')) return $this->gagal($this->Mod_acctrx->error);
            $this->db->where('id', $b->id)->update('tbl_mk_penjualan_bayar', array('id_pelunasan' => null));
        }
        if ( ! $this->Mod_acctrx->faktur_batal($r->id_faktur, 'AR')) return $this->gagal($this->Mod_acctrx->error);
        if ($r->ref_fee && ! $this->akuntansi->hapus_jurnal($r->ref_fee)) return $this->gagal($this->akuntansi->error);
        $this->db->where('id', $r->id)->update('tbl_mk_penjualan', array('id_faktur' => null, 'ref_fee' => ''));
        return true;
    }

    /* ======================= laporan bulanan ======================= */
    /**
     * Data laporan satu periode (YYYY-MM): penjualan bulan ini, penerimaan kas bulan ini (termasuk SPK bulan lalu),
     * piutang outstanding per akhir bulan, rekap per sales / tipe / cara bayar, umur piutang, biaya penjualan.
     */
    public function laporan($periode, $wilayah = null, $sales = '')
    {
        $awal = $periode . '-01'; $akhir = date('Y-m-t', strtotime($awal));
        $f = array('wilayah' => $wilayah, 'sales' => $sales);
        $jual = array_values(array_filter($this->daftar($f + array('dari' => $awal, 'sampai' => $akhir, 'per' => $akhir)), function ($r) { return $r->status === 'AKTIF'; }));
        usort($jual, function ($a, $b) { return strcmp($a->tgl_spk . $a->no_spk, $b->tgl_spk . $b->no_spk); }); // urut tanggal naik untuk akuntansi
        $semua = array_values(array_filter($this->daftar($f + array('sampai' => $akhir, 'per' => $akhir)), function ($r) { return $r->status === 'AKTIF'; }));
        $piutang = array_values(array_filter($semua, function ($r) { return $r->sisa > 0.5; }));
        usort($piutang, function ($a, $b) { return $b->umur <=> $a->umur; }); // paling lama di atas
        // penerimaan kas bulan ini
        $idx = array(); foreach ($semua as $r) $idx[$r->id] = $r;
        $terima = array();
        if ($idx) foreach (array_chunk(array_keys($idx), 500) as $c)
            foreach ($this->db->where_in('id_penjualan', $c)->where('tanggal >=', $awal)->where('tanggal <=', $akhir)->order_by('tanggal')->get('tbl_mk_penjualan_bayar')->result() as $b) { $b->pj = $idx[$b->id_penjualan]; $terima[] = $b; }
        $sum = function ($rows, $k) { $t = 0; foreach ($rows as $r) $t += (float) $r->$k; return $t; };
        $k = array('unit' => count($jual), 'otr' => $sum($jual, 'harga_otr'), 'diskon' => $sum($jual, 'diskon'), 'netto' => $sum($jual, 'netto'), 'dpp' => $sum($jual, 'dpp'),
            'ppn' => $sum($jual, 'ppn'), 'bbn' => $sum($jual, 'bbn'), 'tagihan' => $sum($jual, 'tagihan'), 'fee' => $sum($jual, 'fee_mediator'), 'komisi' => $sum($jual, 'komisi_sales'),
            'terima' => $sum($terima, 'jumlah'), 'terima_jual' => $sum($jual, 'diterima'), 'piutang' => $sum($piutang, 'sisa'), 'n_piutang' => count($piutang),
            'tunai' => count(array_filter($jual, function ($r) { return $r->cara_bayar === 'TUNAI'; })), 'belum_posting' => count(array_filter($semua, function ($r) { return ! $r->id_faktur; })),
            'telat' => count(array_filter($piutang, function ($r) { return $r->telat > 0; })));
        $k['kredit'] = $k['unit'] - $k['tunai'];
        $k['piutang_leasing'] = $sum(array_filter($piutang, function ($r) { return $r->cara_bayar === 'KREDIT' && $r->leasing_cair <= 0; }), 'sisa');
        $k['diskon_pct'] = $k['otr'] > 0 ? $k['diskon'] / $k['otr'] : 0;
        $grup = function ($rows, $kunci) {
            $o = array();
            foreach ($rows as $r) {
                $g = is_callable($kunci) ? $kunci($r) : ($r->$kunci ?: '(kosong)');
                if ( ! isset($o[$g])) $o[$g] = (object) array('nama' => $g, 'unit' => 0, 'netto' => 0, 'diskon' => 0, 'dpp' => 0, 'diterima' => 0, 'sisa' => 0, 'fee' => 0);
                $o[$g]->unit++; $o[$g]->netto += $r->netto; $o[$g]->diskon += $r->diskon; $o[$g]->dpp += $r->dpp; $o[$g]->diterima += $r->diterima; $o[$g]->sisa += $r->sisa; $o[$g]->fee += $r->biaya_jual;
            }
            uasort($o, function ($a, $b) { return $b->netto <=> $a->netto; });
            return array_values($o);
        };
        $umur = array('0-30' => 0, '31-60' => 0, '61-90' => 0, '> 90' => 0);
        foreach ($piutang as $r) { $u = $r->umur; $umur[$u <= 30 ? '0-30' : ($u <= 60 ? '31-60' : ($u <= 90 ? '61-90' : '> 90'))] += $r->sisa; }
        return array('periode' => $periode, 'awal' => $awal, 'akhir' => $akhir, 'kpi' => $k, 'jual' => $jual, 'terima' => $terima, 'piutang' => $piutang, 'umur' => $umur,
            'per_sales' => $grup($jual, 'nama_sales'), 'per_tipe' => $grup($jual, 'tipe_kendaraan'),
            'per_bayar' => $grup($jual, function ($r) { return $r->cara_bayar === 'KREDIT' ? 'Kredit - ' . ($r->leasing ?: '?') : 'Tunai'; }),
            'per_wilayah' => $grup($jual, 'wilayah'));
    }

    /** daftar sales (dari data penjualan & stok chasis) */
    public function sales_list()
    {
        $o = array();
        foreach ($this->db->distinct()->select('nama_sales n')->where('nama_sales !=', '')->get('tbl_mk_penjualan')->result() as $r) $o[strtoupper($r->n)] = 1;
        if ($this->db->table_exists('tbl_mk_chasis')) foreach ($this->db->distinct()->select('sales n')->where('sales !=', '')->get('tbl_mk_chasis')->result() as $r) $o[strtoupper(trim($r->n))] = 1;
        unset($o['KANTOR']); ksort($o);
        return array_keys($o);
    }
}
