<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mesin harga After Sales & penjualan part:
 *  - tarif jasa XENTRY per jenis bayar (Cash / Internal / Warranty / Goodwill)
 *  - diskon khusus customer (periode, jasa / part / keduanya)
 *  - diskon group part (periode, diatur di Pengaturan Gudang)
 *  - penerapan ke estimasi service (WO) dan estimasi penawaran gudang
 * Diskon customer & group dihitung bertingkat: 1 - (1 - c) x (1 - g).
 * Baris yang diskonnya diubah manual (diskon_sumber = MANUAL) tidak ditimpa.
 */
class Diskon
{
    /** kolom tarif per jenis bayar (status_service) */
    public static $KOLOM_TARIF = array('C' => 'price', 'I' => 'price_internal', 'W' => 'price_warranty', 'GW' => 'price_goodwill');
    public static $NAMA_TARIF = array('C' => 'Cash', 'I' => 'Internal', 'W' => 'Warranty', 'GW' => 'Goodwill');

    protected $CI;
    public $error = '';

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->pastikan_skema();
    }

    private function db() { return $this->CI->db; }

    /* ======================= skema (dibuat otomatis bila belum ada) ======================= */
    public function pastikan_skema()
    {
        $db = $this->db();
        if ($this->CI->session && $this->CI->session->userdata('skema_v8') === 'ok') return;
        $siap = $db->table_exists('tbl_af_paket_item') && $db->table_exists('tbl_disc_customer')
            && $db->table_exists('tbl_wh_disc_group_item') && $db->field_exists('price_goodwill', 'tbl_after_sales_operation_time')
            && $db->field_exists('disc_grp', 'tbl_after_sales') && $db->field_exists('diskon_sumber', 'tbl_wh_detail_estimasi_penawaran')
            && $db->field_exists('wilayah', 'tbl_wh_disc_group') && $db->field_exists('diskon_tipe', 'tbl_af_detail_estimasi_penawaran');
        if ( ! $siap) $siap = $this->buat_skema();
        if ($siap && $this->CI->session) $this->CI->session->set_userdata('skema_v8', 'ok');
    }

    private function buat_skema()
    {
        $db = $this->db(); $debug = $db->db_debug; $db->db_debug = false;
        $kol = array(
            array('tbl_after_sales_operation_time', 'price_internal', "decimal(12,0) NOT NULL DEFAULT 0"),
            array('tbl_after_sales_operation_time', 'price_warranty', "decimal(12,0) NOT NULL DEFAULT 0"),
            array('tbl_after_sales_operation_time', 'price_goodwill', "decimal(12,0) NOT NULL DEFAULT 0"),
            array('tbl_after_sales_operation_time', 'updated_at', "datetime NULL DEFAULT NULL"),
            array('tbl_after_sales', 'reg_date', "date NULL DEFAULT NULL"),
            array('tbl_after_sales', 'last_mileage', "varchar(25) NOT NULL DEFAULT ''"),
            array('tbl_after_sales', 'disc_cus', "enum('N','Y') NOT NULL DEFAULT 'N'"),
            array('tbl_after_sales', 'disc_grp', "enum('N','Y') NOT NULL DEFAULT 'N'"),
            array('tbl_af_detail_estimasi_penawaran', 'diskon_sumber', "varchar(20) NOT NULL DEFAULT ''"),
            array('tbl_wh_estimasi_penawaran', 'disc_cus', "enum('N','Y') NOT NULL DEFAULT 'N'"),
            array('tbl_wh_estimasi_penawaran', 'disc_grp', "enum('N','Y') NOT NULL DEFAULT 'N'"),
            array('tbl_wh_detail_estimasi_penawaran', 'diskon_sumber', "varchar(20) NOT NULL DEFAULT ''"),
        );
        $baruTarif = ! $db->field_exists('price_internal', 'tbl_after_sales_operation_time');
        foreach ($kol as $k) if ($db->table_exists($k[0]) && ! $db->field_exists($k[1], $k[0])) $db->query('ALTER TABLE `' . $k[0] . '` ADD COLUMN `' . $k[1] . '` ' . $k[2]);
        if ($baruTarif && $db->field_exists('price_internal', 'tbl_after_sales_operation_time'))
            $db->query('UPDATE tbl_after_sales_operation_time SET price_internal = price, price_warranty = price, price_goodwill = price');
        $t = "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        $db->query("CREATE TABLE IF NOT EXISTS `tbl_disc_customer` (`id` int NOT NULL AUTO_INCREMENT, `kode_cus` varchar(15) NOT NULL DEFAULT '', `nama_cus` varchar(150) NOT NULL DEFAULT '',
            `berlaku` enum('J','P','JP') NOT NULL DEFAULT 'JP', `disc_jasa` decimal(5,2) NOT NULL DEFAULT 0, `disc_part` decimal(5,2) NOT NULL DEFAULT 0,
            `tgl_mulai` date NOT NULL, `tgl_selesai` date NOT NULL, `keterangan` varchar(250) NOT NULL DEFAULT '', `aktif` enum('Y','N') NOT NULL DEFAULT 'Y',
            `dibuat_oleh` varchar(50) NOT NULL DEFAULT '', `dibuat_pada` datetime NULL DEFAULT NULL, `diubah_pada` datetime NULL DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `idx_dc_cus` (`kode_cus`), KEY `idx_dc_periode` (`tgl_mulai`, `tgl_selesai`)) $t");
        $db->query("CREATE TABLE IF NOT EXISTS `tbl_wh_disc_group` (`id` int NOT NULL AUTO_INCREMENT, `kode` varchar(20) NOT NULL, `nama` varchar(100) NOT NULL DEFAULT '',
            `diskon` decimal(5,2) NOT NULL DEFAULT 0, `tgl_mulai` date NOT NULL, `tgl_selesai` date NOT NULL, `keterangan` varchar(250) NOT NULL DEFAULT '',
            `aktif` enum('Y','N') NOT NULL DEFAULT 'Y', `dibuat_oleh` varchar(50) NOT NULL DEFAULT '', `dibuat_pada` datetime NULL DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uk_dg_kode` (`kode`)) $t");
        $db->query("CREATE TABLE IF NOT EXISTS `tbl_wh_disc_group_item` (`id` int NOT NULL AUTO_INCREMENT, `id_group` int NOT NULL, `no_part` varchar(50) NOT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uk_dgi` (`id_group`, `no_part`), KEY `idx_dgi_part` (`no_part`)) $t");
        $db->query("CREATE TABLE IF NOT EXISTS `tbl_af_paket` (`id` int NOT NULL AUTO_INCREMENT, `kode` varchar(20) NOT NULL, `nama` varchar(100) NOT NULL DEFAULT '',
            `keterangan` varchar(250) NOT NULL DEFAULT '', `aktif` enum('Y','N') NOT NULL DEFAULT 'Y', `dibuat_oleh` varchar(50) NOT NULL DEFAULT '', `dibuat_pada` datetime NULL DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uk_pk_kode` (`kode`)) $t");
        $db->query("CREATE TABLE IF NOT EXISTS `tbl_af_paket_item` (`id` int NOT NULL AUTO_INCREMENT, `id_paket` int NOT NULL, `jenis` enum('S','P') NOT NULL DEFAULT 'S',
            `kode` varchar(50) NOT NULL, `nama` varchar(150) NOT NULL DEFAULT '', `qty` decimal(8,2) NOT NULL DEFAULT 1, `urut` int NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`), KEY `idx_pki_paket` (`id_paket`)) $t");
        // menu After Sales (hak akses disalin dari menu Operation Time)
        if ($db->table_exists('tbl_submenu')) {
            $db->query("INSERT INTO tbl_submenu (nama_submenu, link, icon, id_menu, is_active, urutan) SELECT * FROM (SELECT 'Diskon Customer' n, 'DiskonCustomer' l, 'fas fa-percent' i, 66 m, 'Y' a, 10 u UNION ALL SELECT 'Paket Service (FSP)', 'PaketService', 'fas fa-box-open', 66, 'Y', 11) x WHERE NOT EXISTS (SELECT 1 FROM tbl_submenu s WHERE s.link = x.l)");
            $db->query("INSERT INTO tbl_akses_submenu (id_level, id_submenu, view_level, add_level, edit_level, delete_level, print_level, upload_level)
                SELECT r.id_level, s.id_submenu, r.view_level, r.add_level, r.edit_level, r.delete_level, r.print_level, r.upload_level FROM tbl_akses_submenu r
                JOIN tbl_submenu ref ON ref.id_submenu = r.id_submenu AND ref.link = 'OperationTime' JOIN tbl_submenu s ON s.link IN ('DiskonCustomer', 'PaketService')
                WHERE NOT EXISTS (SELECT 1 FROM (SELECT id_level, id_submenu FROM tbl_akses_submenu) a WHERE a.id_level = r.id_level AND a.id_submenu = s.id_submenu)");
        }
        // v8: diskon nominal / persen, wilayah, diskon per part di group
        $v8 = array(
            array('tbl_disc_customer', 'tipe_jasa', "enum('P','N') NOT NULL DEFAULT 'P'"),
            array('tbl_disc_customer', 'tipe_part', "enum('P','N') NOT NULL DEFAULT 'P'"),
            array('tbl_disc_customer', 'wilayah', "varchar(35) NOT NULL DEFAULT ''"),
            array('tbl_wh_disc_group', 'tipe', "enum('P','N') NOT NULL DEFAULT 'P'"),
            array('tbl_wh_disc_group', 'wilayah', "varchar(35) NOT NULL DEFAULT ''"),
            array('tbl_wh_disc_group_item', 'diskon', "decimal(14,2) NULL DEFAULT NULL"),
            array('tbl_wh_disc_group_item', 'tipe', "enum('P','N') NULL DEFAULT NULL"),
            array('tbl_af_detail_estimasi_penawaran', 'diskon_tipe', "enum('P','N') NOT NULL DEFAULT 'P'"),
            array('tbl_af_detail_estimasi_penawaran', 'diskon_nilai', "decimal(14,2) NOT NULL DEFAULT 0"),
            array('tbl_wh_detail_estimasi_penawaran', 'diskon_tipe', "enum('P','N') NOT NULL DEFAULT 'P'"),
            array('tbl_wh_detail_estimasi_penawaran', 'diskon_nilai', "decimal(14,2) NOT NULL DEFAULT 0"),
        );
        $db->data_cache = array();
        foreach ($v8 as $k) if ($db->table_exists($k[0]) && ! $db->field_exists($k[1], $k[0])) $db->query('ALTER TABLE `' . $k[0] . '` ADD COLUMN `' . $k[1] . '` ' . $k[2]);
        $db->query("ALTER TABLE tbl_disc_customer MODIFY disc_jasa decimal(14,2) NOT NULL DEFAULT 0, MODIFY disc_part decimal(14,2) NOT NULL DEFAULT 0");
        $db->query("ALTER TABLE tbl_wh_disc_group MODIFY diskon decimal(14,2) NOT NULL DEFAULT 0");
        $db->db_debug = $debug;
        $db->data_cache = array(); // reset cache list_fields / table_exists CI
        return $db->table_exists('tbl_af_paket_item') && $db->field_exists('disc_grp', 'tbl_after_sales') && $db->field_exists('diskon_tipe', 'tbl_wh_detail_estimasi_penawaran');
    }

    /* ======================= tarif jasa ======================= */
    /**
     * Tarif per jam operasi untuk jenis bayar (C/I/W/GW); null bila kode tidak ada di XENTRY.
     * Kode XENTRY bisa punya beberapa varian deskripsi, jadi deskripsi dipakai untuk memilih baris yang tepat.
     */
    public function tarif_jasa($code, $ciw = 'C', $deskripsi = null, $id_x = 0, $jam = null)
    {
        $code = trim((string) $code);
        if ($code === '') return null;
        $rows = $this->db()->where('code', $code)->order_by('id_x', 'DESC')->get('tbl_after_sales_operation_time')->result();
        if ( ! $rows) return null;
        $norm = function ($t) { return strtolower(preg_replace('/\s+/', ' ', trim((string) $t))); };
        $r = null; $skor = -1;
        foreach ($rows as $x) {
            if ($id_x && (int) $x->id_x === (int) $id_x) { $r = $x; break; } // baris yang dipilih di daftar operasi
            $n = ($deskripsi !== null && $norm($x->description) === $norm($deskripsi) ? 2 : 0)
               + ($jam !== null && (float) str_replace(',', '.', $x->duration) == (float) str_replace(',', '.', (string) $jam) ? 1 : 0);
            if ($n > $skor) { $r = $x; $skor = $n; }
        }
        $k = isset(self::$KOLOM_TARIF[$ciw]) ? self::$KOLOM_TARIF[$ciw] : 'price';
        $v = isset($r->$k) ? (float) $r->$k : 0;
        return $v > 0 ? $v : (float) $r->price; // belum diisi: pakai tarif Cash
    }

    /* ======================= diskon ======================= */
    /*
     * Satu diskon = array('t' => 'P' (persen) | 'N' (nominal Rp per unit), 'v' => nilai, 'src' => sumber).
     * Beberapa diskon dihitung bertingkat: persen dari harga setelah diskon sebelumnya, nominal dikurangkan langsung.
     */

    /** wilayah transaksi = wilayah user yang memproses */
    public function wilayah() { return trim((string) $this->CI->session->userdata('lokasi')); }

    /** harga net per unit setelah daftar diskon */
    public static function potong($harga, array $list)
    {
        $net = (float) $harga;
        foreach ($list as $d) {
            if ( ! $d || (float) $d['v'] <= 0) continue;
            $net -= $d['t'] === 'N' ? (float) $d['v'] : $net * min(100, (float) $d['v']) / 100;
        }
        return max(0, $net);
    }

    /** "10%" / "Rp 50.000" */
    public static function label($t, $v)
    {
        if ((float) $v <= 0) return '';
        return $t === 'N' ? 'Rp ' . number_format((float) $v, 0, ',', '.') : self::pct($v) . '%';
    }

    /**
     * Input diskon manual: "10" / "10%" = persen, "Rp 50.000" / "50000" (> 100) = nominal per unit.
     * Kosong / 0 = tanpa diskon (null).
     */
    public static function parse($s, $tipe = null)
    {
        $s = trim(strip_tags((string) $s));
        if ($s === '') return null;
        $rp = stripos($s, 'rp') !== false;
        $x = preg_replace('/[^0-9.,]/', '', $s);
        if ($rp || $tipe === 'N') { $v = (float) str_replace(array('.', ','), array('', '.'), $x); $t = 'N'; }
        else {
            // 12,5 -> 12.5 ; 50.000 -> 50000
            $v = preg_match('/^\d{1,3}(\.\d{3})+$/', $x) ? (float) str_replace('.', '', $x) : (float) str_replace(',', '.', $x);
            $t = ($tipe === 'P' || $v <= 100) ? 'P' : 'N';
        }
        if ($v <= 0) return null;
        return array('t' => $t, 'v' => $t === 'P' ? min(100, $v) : $v, 'src' => 'MANUAL');
    }

    /** kondisi wilayah: diskon tanpa wilayah berlaku di semua wilayah */
    private function filter_wilayah($kolom, $wil)
    {
        $db = $this->db();
        if ( ! $db->field_exists('wilayah', $kolom === 'c' ? 'tbl_disc_customer' : 'tbl_wh_disc_group')) return;
        $db->group_start()->where($kolom . '.wilayah', '');
        if ($wil !== '') $db->or_where($kolom . '.wilayah', $wil);
        $db->group_end();
    }

    /** diskon customer aktif: array('jasa' => diskon|null, 'part' => diskon|null, 'rows' => [...]) */
    public function persen_customer($kode, $nama = '', $tgl = null, $wil = null)
    {
        $o = array('jasa' => null, 'part' => null, 'rows' => array());
        $kode = trim((string) $kode); $nama = strtoupper(trim((string) $nama));
        if ($kode === '' && $nama === '') return $o;
        $tgl = $tgl ?: date('Y-m-d');
        $wil = $wil === null ? $this->wilayah() : (string) $wil;
        $db = $this->db();
        $db->from('tbl_disc_customer c')->where('c.aktif', 'Y')->where('c.tgl_mulai <=', $tgl)->where('c.tgl_selesai >=', $tgl);
        $this->filter_wilayah('c', $wil);
        $db->group_start();
        if ($kode !== '') $db->where('c.kode_cus', $kode);
        if ($nama !== '') $db->or_where('UPPER(TRIM(c.nama_cus))', $nama);
        $db->group_end();
        if ($db->field_exists('wilayah', 'tbl_disc_customer')) $db->order_by("c.wilayah = ''", 'ASC', false); // wilayah spesifik didahulukan
        $rows = $db->order_by('c.id', 'DESC')->get()->result();
        foreach ($rows as $r) {
            if ($o['jasa'] === null && $r->berlaku !== 'P' && (float) $r->disc_jasa > 0) $o['jasa'] = array('t' => $r->tipe_jasa ?? 'P', 'v' => (float) $r->disc_jasa, 'src' => 'CUS');
            if ($o['part'] === null && $r->berlaku !== 'J' && (float) $r->disc_part > 0) $o['part'] = array('t' => $r->tipe_part ?? 'P', 'v' => (float) $r->disc_part, 'src' => 'CUS');
        }
        $o['rows'] = $rows;
        return $o;
    }

    /**
     * Diskon group part aktif per no_part: array(no_part => diskon).
     * $parts: daftar no_part, atau array(no_part => harga) agar dipilih potongan terbesar bila part ada di beberapa group.
     * Diskon per part di group (bila diisi) menggantikan diskon group.
     */
    public function persen_group(array $parts, $tgl = null, $wil = null)
    {
        $harga = array();
        foreach ($parts as $k => $v) { if (is_string($k)) $harga[trim($k)] = (float) $v; else $harga[trim((string) $v)] = 0; }
        unset($harga['']);
        $o = array();
        if ( ! $harga) return $o;
        $tgl = $tgl ?: date('Y-m-d');
        $wil = $wil === null ? $this->wilayah() : (string) $wil;
        $db = $this->db();
        $v8 = $db->field_exists('tipe', 'tbl_wh_disc_group');
        foreach (array_chunk(array_keys($harga), 500) as $c) {
            $db->select('i.no_part, g.diskon, g.kode' . ($v8 ? ', g.tipe, i.diskon AS d_item, i.tipe AS t_item' : ''), false)
                ->from('tbl_wh_disc_group_item i')->join('tbl_wh_disc_group g', 'g.id = i.id_group')
                ->where('g.aktif', 'Y')->where('g.tgl_mulai <=', $tgl)->where('g.tgl_selesai >=', $tgl)->where_in('i.no_part', $c);
            if ($v8) $this->filter_wilayah('g', $wil);
            foreach ($db->order_by('g.id', 'DESC')->get()->result() as $r) {
                $k = trim($r->no_part);
                $d = ($v8 && $r->d_item !== null) ? array('t' => $r->t_item ?: ($r->tipe ?: 'P'), 'v' => (float) $r->d_item)
                                                  : array('t' => $v8 ? ($r->tipe ?: 'P') : 'P', 'v' => (float) $r->diskon);
                if ($d['v'] <= 0) continue;
                $d['src'] = 'GRP:' . $r->kode;
                $h = $harga[$k] > 0 ? $harga[$k] : 100000; // tanpa harga: bandingkan pada harga acuan
                if ( ! isset($o[$k]) || self::potong($h, array($d)) < self::potong($h, array($o[$k]))) $o[$k] = $d;
            }
        }
        return $o;
    }

    /** gabungan 2 persen bertingkat (dipertahankan untuk kompatibilitas) */
    public static function gabung($a, $b)
    {
        $a = max(0, min(100, (float) $a)); $b = max(0, min(100, (float) $b));
        return round(100 * (1 - (1 - $a / 100) * (1 - $b / 100)), 2);
    }

    /** angka persen tanpa nol berlebih: 12.50 -> 12.5 */
    public static function pct($v) { $s = rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); return $s === '' ? '0' : $s; }

    /** ringkasan untuk panel di form (customer + jumlah group aktif) */
    public function info($kode, $nama = '', $tgl = null)
    {
        $c = $this->persen_customer($kode, $nama, $tgl);
        $tgl = $tgl ?: date('Y-m-d');
        $db = $this->db();
        $db->from('tbl_wh_disc_group g')->where('g.aktif', 'Y')->where('g.tgl_mulai <=', $tgl)->where('g.tgl_selesai >=', $tgl);
        $this->filter_wilayah('g', $this->wilayah());
        $g = $db->count_all_results();
        $per = array(); foreach ($c['rows'] as $r) $per[] = date('d/m/Y', strtotime($r->tgl_mulai)) . ' – ' . date('d/m/Y', strtotime($r->tgl_selesai));
        $lj = $c['jasa'] ? self::label($c['jasa']['t'], $c['jasa']['v']) : '0%';
        $lp = $c['part'] ? self::label($c['part']['t'], $c['part']['v']) : '0%';
        return array('cus_jasa' => $lj, 'cus_part' => $lp, 'cus_jasa_ada' => (bool) $c['jasa'], 'cus_part_ada' => (bool) $c['part'],
            'cus_ada' => (bool) ($c['jasa'] || $c['part']), 'cus_periode' => implode(', ', array_unique($per)), 'grp_aktif' => $g, 'wilayah' => $this->wilayah());
    }

    /** diskon manual yang tersimpan di baris detail */
    private function diskon_manual($r)
    {
        if (isset($r->diskon_tipe) && $r->diskon_tipe === 'N' && (float) $r->diskon_nilai > 0)
            return array('t' => 'N', 'v' => (float) $r->diskon_nilai, 'src' => 'MANUAL');
        $p = (float) str_replace(',', '.', (string) $r->diskon);
        return $p > 0 ? array('t' => 'P', 'v' => $p, 'src' => 'MANUAL') : null;
    }

    /**
     * Terapkan harga & diskon pada estimasi service (WO).
     * Jasa: tarif XENTRY terbaru sesuai jenis bayar WO (bila $refreshJasa dan WO belum selesai) - diskon customer jasa.
     * Part: harga list - diskon customer part dan/atau diskon group part.
     */
    public function terapkan_service($wo_no, $pakaiCus = null, $pakaiGrp = null, $refreshJasa = true)
    {
        $db = $this->db();
        $wo = $db->get_where('tbl_after_sales', array('wo_no' => $wo_no))->row();
        if ( ! $wo) { $this->error = 'WO tidak ditemukan.'; return false; }
        $pakaiCus = $pakaiCus === null ? ($wo->disc_cus ?? 'N') === 'Y' : (bool) $pakaiCus;
        $pakaiGrp = $pakaiGrp === null ? ($wo->disc_grp ?? 'N') === 'Y' : (bool) $pakaiGrp;
        $db->where('wo_no', $wo_no)->update('tbl_after_sales', array('disc_cus' => $pakaiCus ? 'Y' : 'N', 'disc_grp' => $pakaiGrp ? 'Y' : 'N'));
        $tgl = diskon_tgl_ok($wo->date_open_wo) ? $wo->date_open_wo : date('Y-m-d');
        $cus = $pakaiCus ? $this->persen_customer($wo->customer, $wo->customer_name, $tgl) : array('jasa' => null, 'part' => null);
        $rows = $db->get_where('tbl_af_detail_estimasi_penawaran', array('wo_no' => $wo_no))->result();
        $hp = array(); foreach ($rows as $r) if ($r->validasi_jenis !== 'S') $hp[trim($r->no_part)] = (float) $r->harga;
        $grp = $pakaiGrp ? $this->persen_group($hp, $tgl) : array();
        $ciw = isset(self::$KOLOM_TARIF[$wo->status_service]) ? $wo->status_service : 'C';
        // FSP: WO free service / warranty -> harga part otomatis = DNP gudang (diskon sebesar selisih price list ke DNP)
        $fsp = self::wo_fsp($wo);
        $n = 0;
        foreach ($rows as $r) {
            $jasa = $r->validasi_jenis === 'S';
            $harga = (float) $r->harga;
            if ($jasa && $refreshJasa && $wo->status !== 'F') { $t = $this->tarif_jasa($r->no_part, $ciw, $r->nama_part, 0, $r->jumlah); if ($t !== null) $harga = $t; }
            if (($r->diskon_sumber ?? '') === 'MANUAL') $list = array($this->diskon_manual($r));
            elseif ($jasa) $list = array($cus['jasa']);
            elseif ($fsp && ($dnp = $this->dnp_part($r->no_part)) > 0) {
                if ($harga <= 0) $harga = $dnp;
                $list = $harga > $dnp ? array(array('t' => 'N', 'v' => $harga - $dnp, 'src' => 'DNP')) : array();
            }
            else $list = array($cus['part'], $grp[trim($r->no_part)] ?? null);
            $net = $this->simpan_baris('tbl_af_detail_estimasi_penawaran', $r, $harga, $list);
            if ($jasa && $r->spk !== '')
                $db->where('wo_no', $wo_no)->where('spk', $r->spk)->update('tbl_after_sales_detail_wo', array('harga' => $net, 'total_harga' => round($net * (float) $r->jumlah)));
            $n++;
        }
        $this->refresh_total_service($wo_no);
        return $n;
    }

    /** WO free service / warranty (FSP): harga part mengikuti DNP gudang */
    public static function wo_fsp($wo)
    {
        return $wo && ((isset($wo->free_service) && $wo->free_service === 'Y') || (isset($wo->status_service) && $wo->status_service === 'W'));
    }

    /** DNP (harga net DCVI) part di gudang lokasi user */
    public function dnp_part($no_part)
    {
        $sf = array('jakarta' => 'jkt', 'cibitung' => 'cbt', 'surabaya' => 'sby')[strtolower($this->wilayah())] ?? '';
        if ($sf === '') return 0;
        $b = $this->db()->select('hrg_net_' . $sf . ' AS dnp', false)->get_where('tbl_wh_barang', array('no_part' => trim((string) $no_part)), 1)->row();
        return $b ? (float) $b->dnp : 0;
    }

    /** Terapkan diskon pada estimasi penawaran gudang (penjualan part). */
    public function terapkan_gudang($id_est, $kode_cus, $pakaiCus, $pakaiGrp, $tgl = null)
    {
        $db = $this->db();
        $tgl = $tgl ?: date('Y-m-d');
        $c = $db->get_where('tbl_customer', array('kode_cus' => $kode_cus))->row();
        $cus = $pakaiCus ? $this->persen_customer($kode_cus, $c ? $c->nama_cus : '', $tgl) : array('part' => null);
        $rows = $db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_estimasi_penawaran' => $id_est))->result();
        $hp = array(); foreach ($rows as $r) $hp[trim($r->no_part)] = (float) $r->harga;
        $grp = $pakaiGrp ? $this->persen_group($hp, $tgl) : array();
        foreach ($rows as $r) {
            if (($r->diskon_sumber ?? '') === 'MANUAL') continue;
            $this->simpan_baris('tbl_wh_detail_estimasi_penawaran', $r, (float) $r->harga, array($cus['part'], $grp[trim($r->no_part)] ?? null));
        }
        if ($db->get_where('tbl_wh_estimasi_penawaran', array('id_estimasi_penawaran' => $id_est))->num_rows())
            $db->where('id_estimasi_penawaran', $id_est)->update('tbl_wh_estimasi_penawaran', array('disc_cus' => $pakaiCus ? 'Y' : 'N', 'disc_grp' => $pakaiGrp ? 'Y' : 'N'));
        return count($rows);
    }

    /** simpan diskon manual pada satu baris detail (input "10" / "10%" / "Rp 50.000"); mengembalikan harga net */
    public function simpan_manual($tabel, $id_detail, $input, $tipe = null)
    {
        $r = $this->db()->get_where($tabel, array('id_detail' => (int) $id_detail))->row();
        if ( ! $r) return false;
        return $this->simpan_baris($tabel, $r, (float) $r->harga, array(self::parse($input, $tipe)), 'MANUAL');
    }

    /**
     * Simpan satu baris detail: harga list, diskon (persen setara + tipe/nilai asli), net, total.
     * Mengembalikan harga net per unit.
     */
    public function simpan_baris($tabel, $r, $harga, $list, $paksaSrc = null)
    {
        $list = array_values(array_filter((array) $list, function ($d) { return $d && (float) $d['v'] > 0; }));
        $harga = round((float) $harga);
        $net = round(self::potong($harga, $list));
        $qty = (float) $r->jumlah;
        $pctSetara = $harga > 0 ? 100 * ($harga - $net) / $harga : 0;
        $nominal = false; foreach ($list as $d) if ($d['t'] === 'N') $nominal = true;
        $src = $paksaSrc !== null ? $paksaSrc : implode('+', array_map(function ($d) { return $d['src']; }, $list));
        $set = array('harga' => $harga, 'diskon' => $pctSetara > 0 ? self::pct($pctSetara) : '', 'harga_net' => $net,
            'total_harga' => round($net * $qty), 'total_diskon' => round(($harga - $net) * $qty));
        $db = $this->db();
        if ($db->field_exists('diskon_sumber', $tabel)) $set['diskon_sumber'] = $src;
        if ($db->field_exists('diskon_tipe', $tabel)) {
            $set['diskon_tipe'] = $nominal ? 'N' : 'P';
            $set['diskon_nilai'] = $nominal ? ($harga - $net) : round($pctSetara, 2);
        }
        $db->where('id_detail', $r->id_detail)->update($tabel, $set);
        return $net;
    }

    /** subtotal estimasi service (header) mengikuti detail */
    public function refresh_total_service($wo_no)
    {
        $db = $this->db();
        $t = (float) $db->select('SUM(total_harga) AS t', false)->get_where('tbl_af_detail_estimasi_penawaran', array('wo_no' => $wo_no))->row()->t;
        $h = $db->get_where('tbl_af_estimasi_penawaran', array('wo_no' => $wo_no))->row();
        if ($h) $db->where('wo_no', $wo_no)->update('tbl_af_estimasi_penawaran', array('sub_total' => $t, 't_ppn' => round($t * (float) $h->ppn / 100), 'grand_total' => $t));
    }
}

if ( ! function_exists('diskon_tgl_ok')) {
    function diskon_tgl_ok($t) { return $t && substr((string) $t, 0, 4) !== '0000' && strtotime($t) !== false; }
}
