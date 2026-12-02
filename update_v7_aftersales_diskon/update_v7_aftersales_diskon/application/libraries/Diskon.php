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
        if ($this->CI->session && $this->CI->session->userdata('skema_v7') === 'ok') return;
        $siap = $db->table_exists('tbl_af_paket_item') && $db->table_exists('tbl_disc_customer')
            && $db->table_exists('tbl_wh_disc_group_item') && $db->field_exists('price_goodwill', 'tbl_after_sales_operation_time')
            && $db->field_exists('disc_grp', 'tbl_after_sales') && $db->field_exists('diskon_sumber', 'tbl_wh_detail_estimasi_penawaran');
        if ( ! $siap) $siap = $this->buat_skema();
        if ($siap && $this->CI->session) $this->CI->session->set_userdata('skema_v7', 'ok');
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
        $db->db_debug = $debug;
        $db->data_cache = array(); // reset cache list_fields / table_exists CI
        return $db->table_exists('tbl_af_paket_item') && $db->field_exists('disc_grp', 'tbl_after_sales');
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
    /** diskon customer yang aktif pada tanggal: array('jasa' => %, 'part' => %, 'rows' => [...]) */
    public function persen_customer($kode, $nama = '', $tgl = null)
    {
        $o = array('jasa' => 0.0, 'part' => 0.0, 'rows' => array());
        $kode = trim((string) $kode); $nama = strtoupper(trim((string) $nama));
        if ($kode === '' && $nama === '') return $o;
        $tgl = $tgl ?: date('Y-m-d');
        $db = $this->db();
        $db->from('tbl_disc_customer')->where('aktif', 'Y')->where('tgl_mulai <=', $tgl)->where('tgl_selesai >=', $tgl)->group_start();
        if ($kode !== '') $db->where('kode_cus', $kode);
        if ($nama !== '') $db->or_where('UPPER(TRIM(nama_cus))', $nama);
        $rows = $db->group_end()->order_by('id', 'DESC')->get()->result();
        foreach ($rows as $r) {
            if ($r->berlaku !== 'P') $o['jasa'] = max($o['jasa'], (float) $r->disc_jasa);
            if ($r->berlaku !== 'J') $o['part'] = max($o['part'], (float) $r->disc_part);
        }
        $o['rows'] = $rows;
        return $o;
    }

    /** diskon group per no_part yang aktif pada tanggal: array(no_part => array(%, kode group)) */
    public function persen_group(array $parts, $tgl = null)
    {
        $parts = array_values(array_unique(array_filter(array_map('trim', $parts), 'strlen')));
        $o = array();
        if ( ! $parts) return $o;
        $tgl = $tgl ?: date('Y-m-d');
        foreach (array_chunk($parts, 500) as $c) {
            $rows = $this->db()->select('i.no_part, g.diskon, g.kode')->from('tbl_wh_disc_group_item i')->join('tbl_wh_disc_group g', 'g.id = i.id_group')
                ->where('g.aktif', 'Y')->where('g.tgl_mulai <=', $tgl)->where('g.tgl_selesai >=', $tgl)->where_in('i.no_part', $c)->get()->result();
            foreach ($rows as $r) {
                $k = trim($r->no_part);
                if ( ! isset($o[$k]) || (float) $r->diskon > $o[$k][0]) $o[$k] = array((float) $r->diskon, $r->kode);
            }
        }
        return $o;
    }

    public static function gabung($a, $b)
    {
        $a = max(0, min(100, (float) $a)); $b = max(0, min(100, (float) $b));
        return round(100 * (1 - (1 - $a / 100) * (1 - $b / 100)), 2);
    }

    /** angka persen tanpa nol berlebih: 12.50 -> 12.5 */
    public static function pct($v) { $s = rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); return $s === '' ? '0' : $s; }

    /** ringkasan untuk ditampilkan di form (customer + jumlah group aktif) */
    public function info($kode, $nama = '', $tgl = null)
    {
        $c = $this->persen_customer($kode, $nama, $tgl);
        $tgl = $tgl ?: date('Y-m-d');
        $g = $this->db()->where('aktif', 'Y')->where('tgl_mulai <=', $tgl)->where('tgl_selesai >=', $tgl)->count_all_results('tbl_wh_disc_group');
        $per = array(); foreach ($c['rows'] as $r) $per[] = date('d/m/Y', strtotime($r->tgl_mulai)) . ' – ' . date('d/m/Y', strtotime($r->tgl_selesai));
        return array('cus_jasa' => $c['jasa'], 'cus_part' => $c['part'], 'cus_ada' => (bool) $c['rows'], 'cus_periode' => implode(', ', array_unique($per)), 'grp_aktif' => $g);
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
        $cus = $pakaiCus ? $this->persen_customer($wo->customer, $wo->customer_name, $tgl) : array('jasa' => 0, 'part' => 0);
        $rows = $db->get_where('tbl_af_detail_estimasi_penawaran', array('wo_no' => $wo_no))->result();
        $grp = $pakaiGrp ? $this->persen_group(array_map(function ($r) { return $r->no_part; }, $rows), $tgl) : array();
        $ciw = isset(self::$KOLOM_TARIF[$wo->status_service]) ? $wo->status_service : 'C';
        $n = 0;
        foreach ($rows as $r) {
            $jasa = $r->validasi_jenis === 'S';
            $harga = (float) $r->harga;
            if ($jasa && $refreshJasa && $wo->status !== 'F') { $t = $this->tarif_jasa($r->no_part, $ciw, $r->nama_part, 0, $r->jumlah); if ($t !== null) $harga = $t; }
            if (($r->diskon_sumber ?? '') === 'MANUAL') {
                $pct = (float) str_replace(',', '.', (string) $r->diskon); $src = 'MANUAL';
            } elseif ($jasa) {
                $pct = (float) $cus['jasa']; $src = $pct > 0 ? 'CUS' : '';
            } else {
                $c = (float) $cus['part']; $g = isset($grp[trim($r->no_part)]) ? $grp[trim($r->no_part)][0] : 0;
                $pct = self::gabung($c, $g); $src = trim(($c > 0 ? 'CUS' : '') . ($c > 0 && $g > 0 ? '+' : '') . ($g > 0 ? 'GRP:' . $grp[trim($r->no_part)][1] : ''), '+');
            }
            $this->simpan_baris('tbl_af_detail_estimasi_penawaran', $r, $harga, $pct, $src);
            if ($jasa && $r->spk !== '') {
                $net = round($harga * (1 - $pct / 100));
                $db->where('wo_no', $wo_no)->where('spk', $r->spk)->update('tbl_after_sales_detail_wo', array('harga' => $net, 'total_harga' => round($net * (float) $r->jumlah)));
            }
            $n++;
        }
        $this->refresh_total_service($wo_no);
        return $n;
    }

    /** Terapkan diskon pada estimasi penawaran gudang (penjualan part). */
    public function terapkan_gudang($id_est, $kode_cus, $pakaiCus, $pakaiGrp, $tgl = null)
    {
        $db = $this->db();
        $tgl = $tgl ?: date('Y-m-d');
        $nama = '';
        $c = $db->get_where('tbl_wh_customer', array('kode_cus' => $kode_cus))->row();
        if ($c) $nama = $c->nama_cus;
        $cus = $pakaiCus ? $this->persen_customer($kode_cus, $nama, $tgl) : array('part' => 0);
        $rows = $db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_estimasi_penawaran' => $id_est))->result();
        $grp = $pakaiGrp ? $this->persen_group(array_map(function ($r) { return $r->no_part; }, $rows), $tgl) : array();
        foreach ($rows as $r) {
            if (($r->diskon_sumber ?? '') === 'MANUAL') continue;
            $cc = (float) $cus['part']; $g = isset($grp[trim($r->no_part)]) ? $grp[trim($r->no_part)][0] : 0;
            $src = trim(($cc > 0 ? 'CUS' : '') . ($cc > 0 && $g > 0 ? '+' : '') . ($g > 0 ? 'GRP:' . $grp[trim($r->no_part)][1] : ''), '+');
            $this->simpan_baris('tbl_wh_detail_estimasi_penawaran', $r, (float) $r->harga, self::gabung($cc, $g), $src);
        }
        if ($db->get_where('tbl_wh_estimasi_penawaran', array('id_estimasi_penawaran' => $id_est))->num_rows())
            $db->where('id_estimasi_penawaran', $id_est)->update('tbl_wh_estimasi_penawaran', array('disc_cus' => $pakaiCus ? 'Y' : 'N', 'disc_grp' => $pakaiGrp ? 'Y' : 'N'));
        return count($rows);
    }

    /** simpan satu baris detail (harga list, % diskon, net, total) */
    public function simpan_baris($tabel, $r, $harga, $pct, $src)
    {
        $pct = max(0, min(100, (float) $pct));
        $net = round($harga * (1 - $pct / 100));
        $qty = (float) $r->jumlah;
        $set = array('harga' => round($harga), 'diskon' => $pct > 0 ? self::pct($pct) : '', 'harga_net' => $net,
            'total_harga' => round($net * $qty), 'total_diskon' => round(($harga - $net) * $qty));
        if ($this->db()->field_exists('diskon_sumber', $tabel)) $set['diskon_sumber'] = $src;
        $this->db()->where('id_detail', $r->id_detail)->update($tabel, $set);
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
