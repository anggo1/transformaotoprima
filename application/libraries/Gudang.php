<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Bantuan modul Gudang (v17):
 *  - aturan harga jual part (READY = DNP + margin %, INDENT = Price List)
 *  - nomor Surat Jalan / Delivery Order (saran otomatis, boleh diubah manual, tidak boleh dobel)
 *  - stok keluar (dikurangi langsung di database, tidak dari angka di form)
 *  - data cetak Delivery Order (satu format untuk WO, PO dan Non PO)
 */
class Gudang
{
    protected $CI;
    public $error = '';

    /** tabel header barang keluar yang memakai nomor SJ */
    private static $TABEL_SJ = array(
        'tbl_wh_part_keluar'         => 'no_sj',
        'tbl_wh_part_keluar_po'      => 'no_sj',
        'tbl_wh_part_keluar_service' => 'no_sj',
    );

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    private function db() { return $this->CI->db; }

    public function lokasi() { return trim((string) $this->CI->session->userdata('lokasi')); }

    /** akhiran kolom per lokasi: jkt / cbt / sby */
    public function suffix($lokasi = null)
    {
        $l = strtolower($lokasi === null ? $this->lokasi() : $lokasi);
        if ($l === 'jakarta') return 'jkt';
        if ($l === 'cibitung') return 'cbt';
        if ($l === 'surabaya') return 'sby';
        return '';
    }

    public static function angka($v)
    {
        if (is_int($v) || is_float($v)) return (float) $v;
        $s = trim(strip_tags((string) $v));
        if ($s === '') return 0.0;
        $s = preg_replace('/[^0-9,.\-]/', '', $s);
        // 1.234.567 atau 1,234,567 -> ribuan ; 12,5 -> desimal
        if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $s)) $s = str_replace('.', '', $s);
        elseif (preg_match('/^-?\d{1,3}(,\d{3})+$/', $s)) $s = str_replace(',', '', $s);
        else $s = str_replace(',', '.', $s);
        return (float) $s;
    }

    /* ======================= HARGA ======================= */

    /** margin harga jual part READY (persen) untuk lokasi */
    public function margin($lokasi = null)
    {
        $lokasi = $lokasi === null ? $this->lokasi() : $lokasi;
        if ( ! $this->db()->field_exists('margin_part', 'aplikasi')) return 0.0;
        $r = $this->db()->select('margin_part')->get_where('aplikasi', array('lokasi' => $lokasi), 1)->row();
        return $r ? (float) $r->margin_part : 0.0;
    }

    public function simpan_margin($persen, $lokasi = null)
    {
        $lokasi = $lokasi === null ? $this->lokasi() : $lokasi;
        if ( ! $this->db()->field_exists('margin_part', 'aplikasi')) { $this->error = 'Jalankan dulu database/migrasi_v17_gudang_keluhan.sql'; return false; }
        $p = max(0, min(500, self::angka($persen)));
        $this->db()->where('lokasi', $lokasi)->update('aplikasi', array('margin_part' => $p));
        return $p;
    }

    /** data barang (baris tbl_wh_barang) berdasarkan no part */
    public function barang($no_part)
    {
        return $this->db()->get_where('tbl_wh_barang', array('no_part' => trim((string) $no_part)), 1)->row();
    }

    /** jenis harga DCVI: Reguler / VOR / Courier (v20) */
    public static $JENIS = array('REG' => 'Reguler', 'VOR' => 'VOR', 'COUR' => 'Courier');

    public static function jenis($j)
    {
        $j = strtoupper(trim((string) $j));
        return isset(self::$JENIS[$j]) ? $j : 'REG';
    }

    /** diskon DCVI (%) part untuk jenis harga di lokasi: REG = discount_x, VOR = disc_vor_x, COUR = disc_cour_x */
    public function diskon_jenis($b, $jenis = 'REG', $lokasi = null)
    {
        $sf = $this->suffix($lokasi);
        if ( ! $b || $sf === '') return 0.0;
        $k = array('REG' => 'discount_', 'VOR' => 'disc_vor_', 'COUR' => 'disc_cour_')[self::jenis($jenis)] . $sf;
        return isset($b->$k) ? self::angka($b->$k) : 0.0;
    }

    /**
     * DNP (modal) part sesuai jenis harga.
     *  REG : harga net DCVI tersimpan (hrg_net_x); bila kosong = Price List - diskon reguler
     *  VOR / COUR : Price List - diskon jenis tsb; bila diskon jenis belum diisi memakai DNP reguler
     * return array(dnp, diskon %, jenis yang benar-benar dipakai)
     */
    public function dnp_jenis($b, $jenis = 'REG', $lokasi = null)
    {
        $sf = $this->suffix($lokasi);
        if ( ! $b || $sf === '') return array(0, 0, 'REG');
        $pl = round((float) $b->{'price_list_' . $sf});
        $jenis = self::jenis($jenis);
        if ($jenis !== 'REG') {
            $d = $this->diskon_jenis($b, $jenis, $lokasi);
            if ($pl > 0 && $d > 0) return array(round($pl * (1 - min(100, $d) / 100)), $d, $jenis);
        }
        $dnp = round((float) $b->{'hrg_net_' . $sf});
        $d = $this->diskon_jenis($b, 'REG', $lokasi);
        if ($dnp <= 0 && $pl > 0 && $d > 0) $dnp = round($pl * (1 - min(100, $d) / 100));
        if ($pl > 0 && $dnp > 0) $d = round(($pl - $dnp) / $pl * 100, 2);
        return array($dnp, $d, 'REG');
    }

    /**
     * Harga jual part di lokasi aktif.
     *  READY (stok > 0)  : DNP (sesuai jenis harga) x (1 + margin%), maksimal Price List
     *  INDENT (stok <= 0): Price List
     * Bila acuan kosong (belum ada price list / DNP) harga = 0 dan wajib diisi manual.
     */
    public function harga_jual($b, $lokasi = null, $jenis = 'REG')
    {
        $sf = $this->suffix($lokasi);
        $o = array('harga' => 0, 'price_list' => 0, 'dnp' => 0, 'stok' => 0, 'status' => 'INDENT', 'ket' => 'INDENT', 'margin' => 0, 'jenis' => 'REG', 'diskon_dcvi' => 0);
        if ( ! $b || $sf === '') return $o;
        $pl = round((float) $b->{'price_list_' . $sf});
        list($dnp, $dd, $jp) = $this->dnp_jenis($b, $jenis, $lokasi);
        $stok = (float) $b->{'stok_' . $sf};
        $m = $this->margin($lokasi);
        $o['price_list'] = $pl; $o['dnp'] = $dnp; $o['stok'] = $stok; $o['margin'] = $m; $o['jenis'] = $jp; $o['diskon_dcvi'] = $dd;
        if ($stok > 0) {
            $o['status'] = 'READY';
            $o['ket'] = 'READY ' . (floor($stok) == $stok ? (int) $stok : $stok) . ' PCS';
            $h = $dnp > 0 ? round($dnp * (1 + $m / 100)) : $pl;
            if ($pl > 0 && $h > $pl) $h = $pl;
            $o['harga'] = $h;
        } else {
            $o['harga'] = $pl > 0 ? $pl : ($dnp > 0 ? round($dnp * (1 + $m / 100)) : 0);
        }
        return $o;
    }

    /* ======================= NOMOR SURAT JALAN ======================= */

    /** awalan nomor DO: DO/SP/TOP/yy/ */
    public function awalan_sj($tgl = null)
    {
        $t = $tgl ? strtotime($tgl) : time();
        return 'DO/SP/TOP/' . date('y', $t ?: time()) . '/';
    }

    /** saran nomor SJ berikutnya: nomor terbesar tahun berjalan (semua jenis keluar, lokasi ini) + 1 */
    public function saran_no_sj($tgl = null, $lokasi = null)
    {
        $lokasi = $lokasi === null ? $this->lokasi() : $lokasi;
        $aw = $this->awalan_sj($tgl);
        $max = 0;
        foreach (self::$TABEL_SJ as $t => $k) {
            if ( ! $this->db()->table_exists($t) || ! $this->db()->field_exists($k, $t)) continue;
            $this->db()->select($k . ' AS n', false)->from($t)->like($k, $aw, 'after');
            if ($this->db()->field_exists('lokasi', $t)) $this->db()->where('lokasi', $lokasi);
            foreach ($this->db()->get()->result() as $r) {
                $sisa = substr(trim($r->n), strlen($aw));
                if (preg_match('/^(\d+)/', $sisa, $m) && (int) $m[1] > $max) $max = (int) $m[1];
            }
        }
        return $aw . sprintf('%04d', $max + 1);
    }

    /** true bila nomor SJ sudah dipakai di transaksi keluar lain */
    public function sj_dipakai($no_sj)
    {
        $no = strtoupper(trim((string) $no_sj));
        if ($no === '') return false;
        foreach (self::$TABEL_SJ as $t => $k) {
            if ( ! $this->db()->table_exists($t) || ! $this->db()->field_exists($k, $t)) continue;
            if ($this->db()->where('UPPER(TRIM(' . $k . ')) = ' . $this->db()->escape($no), null, false)->count_all_results($t) > 0) return $t;
        }
        return false;
    }

    /** validasi nomor SJ input user; mengembalikan pesan error atau '' */
    public function cek_no_sj($no_sj)
    {
        $no = trim((string) $no_sj);
        if ($no === '') return 'Nomor Surat Jalan wajib diisi.';
        if (strlen($no) > 50) return 'Nomor Surat Jalan maksimal 50 karakter.';
        if ($this->sj_dipakai($no)) return 'Nomor Surat Jalan ' . $no . ' sudah dipakai. Gunakan nomor lain.';
        return '';
    }

    /* ======================= STOK ======================= */

    /**
     * Cek stok cukup untuk daftar [no_part => qty]. Mengembalikan array pesan (kosong = cukup).
     */
    public function cek_stok(array $qty, $lokasi = null)
    {
        $sf = $this->suffix($lokasi);
        if ($sf === '') return array('Lokasi user belum diatur (Jakarta / Cibitung / Surabaya).');
        $err = array();
        foreach ($qty as $np => $q) {
            if ($q <= 0) continue;
            $b = $this->barang($np);
            if ( ! $b) { $err[] = $np . ' tidak ada di master barang'; continue; }
            $s = (float) $b->{'stok_' . $sf};
            if ($q > $s) $err[] = $np . ' (stok ' . ($s + 0) . ', keluar ' . ($q + 0) . ')';
        }
        return $err;
    }

    /** kurangi stok langsung di database */
    public function kurangi_stok(array $qty, $lokasi = null)
    {
        $sf = $this->suffix($lokasi);
        if ($sf === '') return;
        $kol = 'stok_' . $sf;
        foreach ($qty as $np => $q) {
            if ($q <= 0) continue;
            $this->db()->set($kol, $kol . ' - ' . (float) $q, false)->where('no_part', $np)->update('tbl_wh_barang');
        }
    }

    public function stok($no_part, $lokasi = null)
    {
        $sf = $this->suffix($lokasi); $b = $this->barang($no_part);
        return ($b && $sf !== '') ? (float) $b->{'stok_' . $sf} : 0.0;
    }

    /* ======================= CETAK DELIVERY ORDER ======================= */

    /** tanggal dd-mm-yyyy / yyyy-mm-dd -> yyyy-mm-dd ('' bila tidak valid) */
    public static function tgl_db($t)
    {
        $t = trim((string) $t);
        if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $t, $m)) return checkdate($m[2], $m[1], $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]) : '';
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $t, $m)) return checkdate($m[2], $m[3], $m[1]) ? sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) : '';
        return '';
    }

    /** data perusahaan untuk kop (tabel aplikasi per lokasi) */
    public function kop($lokasi = null)
    {
        $lokasi = $lokasi === null ? $this->lokasi() : $lokasi;
        $r = $this->db()->get_where('aplikasi', array('lokasi' => $lokasi), 1)->row();
        return $r ?: (object) array('nama_owner' => 'PT. Transforma Oto Prima', 'alamat' => '', 'kota' => $lokasi, 'tlp' => '', 'lokasi' => $lokasi);
    }

    /** data customer berdasarkan kode */
    public function customer($kode)
    {
        $kode = trim((string) $kode);
        return $kode === '' ? null : $this->db()->get_where('tbl_customer', array('kode_cus' => $kode), 1)->row();
    }

    /**
     * HTML modal cetak DO.
     * $do = [no_sj, tgl, kepada, alamat, kota, via, kontak, telp, sales_order, po_no, gudang, lokasi,
     *        items => [[no_part, nama, qty, uom, remark], ...]]
     */
    public function cetak_do(array $do, $id_modal = 'cetak-keluar')
    {
        $do += array('no_sj' => '', 'tgl' => date('Y-m-d'), 'kepada' => '', 'alamat' => '', 'kota' => '', 'via' => '', 'kontak' => '',
            'telp' => '', 'sales_order' => '', 'po_no' => '', 'gudang' => '', 'lokasi' => $this->lokasi(), 'items' => array());
        $data = array('do' => (object) $do, 'kop' => $this->kop($do['lokasi']));
        return show_my_print('warehouse/modals/modal_cetak_do', $id_modal, $data, ' modal-xl');
    }
    /* ================= v28: penomoran bulanan ================= */
    /** kode lokasi 3 huruf untuk nomor dokumen: JKT / CBT / SBY */
    public function kode_lokasi($lokasi = null)
    {
        $s = strtoupper($this->suffix($lokasi));
        return $s !== '' ? $s : 'TOP';
    }

    /**
     * Nomor penawaran: SV/TOP/SBY/12/26/0001 (service) atau SP/TOP/SBY/12/26/0001 (sparepart).
     * Urut ulang setiap bulan, per lokasi & per jenis.
     */
    public function nomor_penawaran($jenis, $tgl = null, $lokasi = null)
    {
        $jenis = $jenis === 'SV' ? 'SV' : 'SP';
        $t = strtotime($tgl ?: date('Y-m-d')) ?: time();
        $aw = $jenis . '/TOP/' . $this->kode_lokasi($lokasi) . '/' . date('m', $t) . '/' . date('y', $t) . '/';
        $tabel = $jenis === 'SV' ? 'tbl_af_estimasi_penawaran' : 'tbl_wh_estimasi_penawaran';
        return $aw . sprintf('%04d', $this->urut_max($tabel, 'kode_estimasi_penawaran', $aw) + 1);
    }

    /** nomor DO service: DO/SV/TOP/SBY/12/26/0001, urut ulang setiap bulan */
    public function nomor_do_service($tgl = null, $lokasi = null)
    {
        $t = strtotime($tgl ?: date('Y-m-d')) ?: time();
        $aw = 'DO/SV/TOP/' . $this->kode_lokasi($lokasi) . '/' . date('m', $t) . '/' . date('y', $t) . '/';
        return $aw . sprintf('%04d', $this->urut_max('tbl_after_sales', 'do_no', $aw) + 1);
    }

    /** angka urut terbesar untuk awalan tertentu */
    private function urut_max($tabel, $kolom, $awalan)
    {
        if ( ! $this->db()->table_exists($tabel) || ! $this->db()->field_exists($kolom, $tabel)) return 0;
        $max = 0;
        foreach ($this->db()->select($kolom . ' AS n', false)->like($kolom, $awalan, 'after')->get($tabel)->result() as $r)
            if (preg_match('/^(\d+)/', substr((string) $r->n, strlen($awalan)), $m) && (int) $m[1] > $max) $max = (int) $m[1];
        return $max;
    }
}
