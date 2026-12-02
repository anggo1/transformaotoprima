<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Master customer tunggal (menu After Sales > Customer).
 * Semua modul (After Sales, Gudang, Marketing) menyimpan KODE customer dari tabel ini (tbl_customer).
 * - kelompok customer untuk pengelompokan / laporan
 * - ringkasan & daftar transaksi per customer lintas modul
 * - gabungkan customer ganda (semua transaksi ikut pindah)
 * - hubungkan nama customer lama (ketik bebas di Marketing) ke master
 */
class Mod_customer extends CI_Model
{
    public $error = '';

    /**
     * Tabel yang menyimpan kode customer.
     * kode = kolom kode, nama = kolom nama (salinan), no / tgl / nilai / ket = untuk daftar transaksi.
     */
    public static $REF = array(
        'wo'        => array('t' => 'tbl_after_sales', 'kode' => 'customer', 'nama' => 'customer_name', 'no' => 'wo_no', 'tgl' => 'date_open_wo',
                             'nilai' => '', 'ket' => "CONCAT_WS(' · ', NULLIF(no_pol,''), NULLIF(model,''), NULLIF(type,''), NULLIF(LEFT(customer_complain,80),''))", 'modul' => 'After Sales', 'label' => 'Work Order', 'link' => 'WorkOrder'),
        'est_as'    => array('t' => 'tbl_af_estimasi_penawaran', 'kode' => 'id_customer', 'nama' => '', 'no' => 'kode_estimasi_penawaran', 'tgl' => 'tgl_estimasi_penawaran',
                             'nilai' => 'grand_total', 'ket' => "CONCAT_WS(' · ', wo_no, no_reg, status)", 'modul' => 'After Sales', 'label' => 'Estimasi Service', 'link' => 'EstimasiPenawaranService'),
        'diskon'    => array('t' => 'tbl_disc_customer', 'kode' => 'kode_cus', 'nama' => 'nama_cus', 'no' => 'id', 'tgl' => 'tgl_mulai',
                             'nilai' => '', 'ket' => "CONCAT('Jasa ', disc_jasa, ' · Part ', disc_part, ' · ', aktif)", 'modul' => 'After Sales', 'label' => 'Diskon Customer', 'link' => 'DiskonCustomer'),
        'est_wh'    => array('t' => 'tbl_wh_estimasi_penawaran', 'kode' => 'id_customer', 'nama' => '', 'no' => 'kode_estimasi_penawaran', 'tgl' => 'tgl_estimasi_penawaran',
                             'nilai' => 'grand_total', 'ket' => "CONCAT_WS(' · ', no_reg, status)", 'modul' => 'Gudang', 'label' => 'Estimasi Penawaran Part', 'link' => 'EstimasiPenawaran'),
        'po_masuk'  => array('t' => 'tbl_wh_po_masuk', 'kode' => 'customer', 'nama' => '', 'no' => 'kode_po', 'tgl' => 'tgl_po',
                             'nilai' => 'grand_total', 'ket' => "CONCAT_WS(' · ', kode_pesan, status)", 'modul' => 'Gudang', 'label' => 'PO Masuk Customer', 'link' => 'PoMasuk'),
        'keluar_po' => array('t' => 'tbl_wh_part_keluar_po', 'kode' => 'kode_cus', 'nama' => 'nama_cus', 'no' => 'kode_keluar', 'tgl' => 'tgl_po',
                             'nilai' => '', 'ket' => "CONCAT_WS(' · ', kode_po, no_sj)", 'modul' => 'Gudang', 'label' => 'Part Keluar PO', 'link' => 'PartKeluarPo'),
        'chasis'    => array('t' => 'tbl_mk_chasis', 'kode' => 'kode_cus', 'nama' => 'nama_customer', 'no' => 'no_rangka', 'tgl' => 'tgl_masuk',
                             'nilai' => 'harga', 'ket' => "CONCAT_WS(' · ', type_body, sales)", 'modul' => 'Marketing', 'label' => 'Unit / Chasis', 'link' => 'Chasis'),
        'retail'    => array('t' => 'tbl_mk_chasis_retail', 'kode' => 'kode_cus', 'nama' => 'nama_customer', 'no' => 'no_rangka', 'tgl' => 'tgl_masuk',
                             'nilai' => 'harga_retail', 'ket' => "CONCAT_WS(' · ', type_body, sales)", 'modul' => 'Marketing', 'label' => 'Chasis Retail', 'link' => 'ChasisRetail'),
        'penjualan' => array('t' => 'tbl_mk_penjualan', 'kode' => 'kode_cus', 'nama' => 'nama_konsumen', 'no' => 'no_spk', 'tgl' => 'tgl_spk',
                             'nilai' => 'harga_otr', 'ket' => "CONCAT_WS(' · ', tipe_kendaraan, no_rangka, status)", 'modul' => 'Marketing', 'label' => 'Penjualan Unit', 'link' => 'PenjualanUnit'),
    );

    /** kode khusus di kolom kode_cus Marketing: nama bukan customer (STOCK, DEMO, dll.) */
    const BUKAN_CUSTOMER = '-';

    private $ref_ok = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    /* ==================== skema (tanpa migrasi pun halaman tetap jalan) ==================== */
    public function siapkan()
    {
        $db = $this->db; $d = $db->db_debug; $db->db_debug = false;
        if ( ! $db->table_exists('tbl_customer_kelompok')) {
            $db->query("CREATE TABLE IF NOT EXISTS tbl_customer_kelompok (id INT NOT NULL AUTO_INCREMENT, nama VARCHAR(40) NOT NULL, urutan INT NOT NULL DEFAULT 0,
                PRIMARY KEY (id), UNIQUE KEY uk_ckel_nama (nama)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            $u = 1;
            foreach (array('Bus & Pariwisata', 'Transportasi & Logistik', 'Industri, Tambang & Kontraktor', 'Pemerintahan', 'BUMN & Pelabuhan', 'Dealer & Otomotif',
                'Pendidikan & Lembaga', 'Perorangan', 'Internal / Cabang') as $n) $db->query('INSERT IGNORE INTO tbl_customer_kelompok (nama, urutan) VALUES (?, ?)', array($n, $u++));
            $db->query("INSERT IGNORE INTO tbl_customer_kelompok (nama, urutan) VALUES ('Lainnya', 99)");
        }
        if ( ! $db->field_exists('kelompok', 'tbl_customer')) $db->query("ALTER TABLE tbl_customer ADD COLUMN kelompok VARCHAR(40) NOT NULL DEFAULT '' AFTER detail");
        if ( ! $db->field_exists('dibuat_pada', 'tbl_customer')) $db->query('ALTER TABLE tbl_customer ADD COLUMN dibuat_pada DATETIME NULL DEFAULT NULL');
        if ($db->table_exists('tbl_mk_chasis') && ! $db->field_exists('kode_cus', 'tbl_mk_chasis')) $db->query("ALTER TABLE tbl_mk_chasis ADD COLUMN kode_cus VARCHAR(15) NOT NULL DEFAULT '' AFTER thn_produksi");
        $db->db_debug = $d;
        $db->data_cache = array();
    }

    /** referensi yang tabel & kolomnya ada di database ini */
    public function ref()
    {
        if ($this->ref_ok !== null) return $this->ref_ok;
        $o = array();
        foreach (self::$REF as $k => $r) if ($this->db->table_exists($r['t']) && $this->db->field_exists($r['kode'], $r['t'])) $o[$k] = $r;
        return $this->ref_ok = $o;
    }

    public function kelompok()
    {
        return $this->db->order_by('urutan, nama')->get('tbl_customer_kelompok')->result();
    }

    /* ==================== daftar ==================== */
    private function filter(array $f)
    {
        if (isset($f['kelompok']) && $f['kelompok'] !== '') {
            if ($f['kelompok'] === '(kosong)') $this->db->where("(kelompok = '' OR kelompok IS NULL)", null, false);
            else $this->db->where('kelompok', $f['kelompok']);
        }
        $q = isset($f['q']) ? trim((string) $f['q']) : '';
        if ($q !== '') $this->db->group_start()->like('kode_cus', $q)->or_like('nama_cus', $q)->or_like('kode_nama', $q)->or_like('kota', $q)
            ->or_like('alamat', $q)->or_like('detail', $q)->or_like('no_tlp', $q)->or_like('tlp_person', $q)->group_end();
    }

    public function daftar(array $f, $start, $len, $urut = 'nama')
    {
        $this->filter($f);
        $total = $this->db->count_all_results('tbl_customer', false);
        $order = array('nama' => 'nama_cus ASC', 'kode' => 'kode_cus ASC', 'baru' => 'id_cus DESC', 'kota' => 'kota ASC, nama_cus ASC');
        $rows = $this->db->order_by(isset($order[$urut]) ? $order[$urut] : $order['nama'], '', false)->limit($len, $start)->get()->result();
        $kode = array(); foreach ($rows as $r) $kode[] = $r->kode_cus;
        $jml = $this->hitung_transaksi($kode);
        foreach ($rows as $r) $r->transaksi = isset($jml[$r->kode_cus]) ? $jml[$r->kode_cus] : array();
        return array($total, $rows);
    }

    /** [kode => [ref => jumlah]] untuk daftar kode */
    public function hitung_transaksi(array $kode)
    {
        $o = array(); if ( ! $kode) return $o;
        foreach ($this->ref() as $k => $r) {
            $hit = $k === 'wo' ? 'COUNT(DISTINCT ' . $r['no'] . ')' : 'COUNT(*)';
            $q = $this->db->select($r['kode'] . ' AS kode, ' . $hit . ' AS n', false)->where_in($r['kode'], $kode)->group_by($r['kode'])->get($r['t']);
            if ($q) foreach ($q->result() as $x) $o[$x->kode][$k] = (int) $x->n;
        }
        return $o;
    }

    public function ringkasan_kelompok()
    {
        return $this->db->query("SELECT IF(kelompok = '' OR kelompok IS NULL, '(kosong)', kelompok) AS kelompok, COUNT(*) AS n FROM tbl_customer GROUP BY 1 ORDER BY n DESC")->result();
    }

    public function get($kode)
    {
        return $this->db->get_where('tbl_customer', array('kode_cus' => (string) $kode), 1)->row();
    }

    public function get_id($id)
    {
        return $this->db->get_where('tbl_customer', array('id_cus' => (int) $id), 1)->row();
    }

    /** semua transaksi customer, per modul (maks. $batas baris per jenis) */
    public function transaksi($kode, $batas = 50)
    {
        $o = array();
        foreach ($this->ref() as $k => $r) {
            $sel = $r['no'] . ' AS no, ' . $r['tgl'] . ' AS tgl, ' . ($r['nilai'] !== '' ? $r['nilai'] : 'NULL') . ' AS nilai, ' . $r['ket'] . ' AS ket';
            $db = $this->db->select($sel, false)->where($r['kode'], (string) $kode);
            if ($k === 'wo') $db->group_by($r['no']);
            $q = $db->order_by($r['tgl'], 'DESC')->limit($batas)->get($r['t']);
            $rows = $q ? $q->result() : array();
            $tot = $this->db->select(($k === 'wo' ? 'COUNT(DISTINCT ' . $r['no'] . ')' : 'COUNT(*)') . ' AS n' . ($r['nilai'] !== '' ? ', SUM(' . $r['nilai'] . ') AS s' : ''), false)
                ->where($r['kode'], (string) $kode)->get($r['t'])->row();
            if ( ! $rows && ! ($tot && $tot->n)) continue;
            $o[$k] = array('modul' => $r['modul'], 'label' => $r['label'], 'link' => $r['link'], 'jumlah' => (int) $tot->n,
                'total' => isset($tot->s) ? (float) $tot->s : null, 'akhir' => $rows ? $rows[0]->tgl : null, 'rows' => $rows);
        }
        return $o;
    }

    /* ==================== simpan / hapus ==================== */
    public function kode_baru()
    {
        $r = $this->db->query("SELECT IFNULL(MAX(CAST(SUBSTRING(kode_cus, 4) AS UNSIGNED)), 0) + 1 AS n FROM tbl_customer WHERE kode_cus LIKE 'CS-%'")->row();
        return 'CS-' . str_pad((string) $r->n, 4, '0', STR_PAD_LEFT);
    }

    public function simpan(array $p)
    {
        $id = (int) (isset($p['id_cus']) ? $p['id_cus'] : 0);
        $nama = trim(preg_replace('/\s+/', ' ', (string) (isset($p['nama_cus']) ? $p['nama_cus'] : '')));
        if ($nama === '') { $this->error = 'Nama customer wajib diisi.'; return false; }
        $row = array('nama_cus' => mb_substr(mb_strtoupper($nama), 0, 50));
        $max = array('kode_nama' => 35, 'detail' => 50, 'kelompok' => 40, 'alamat' => 500, 'kota' => 50, 'no_tlp' => 15, 'no_fax' => 15, 'tlp_person' => 15);
        foreach ($max as $k => $m) $row[$k] = mb_substr(trim((string) (isset($p[$k]) ? $p[$k] : '')), 0, $m);
        // nama sama persis dengan customer lain → tolak (cegah data ganda)
        $sama = $this->db->select('kode_cus')->where('UPPER(TRIM(nama_cus)) = ' . $this->db->escape(mb_strtoupper($row['nama_cus'])), null, false)->where('id_cus <>', $id)->get('tbl_customer')->row();
        if ($sama) { $this->error = 'Nama ini sudah dipakai customer ' . $sama->kode_cus . '. Gunakan data itu atau bedakan namanya.'; return false; }
        if ($id) {
            $lama = $this->get_id($id);
            if ( ! $lama) { $this->error = 'Customer tidak ditemukan.'; return false; }
            $this->db->trans_begin();
            $this->db->where('id_cus', $id)->update('tbl_customer', $row);
            // nama yang disalin di transaksi ikut diperbarui
            if ($lama->nama_cus !== $row['nama_cus']) foreach ($this->ref() as $r) if ($r['nama'] !== '')
                $this->db->where($r['kode'], $lama->kode_cus)->update($r['t'], array($r['nama'] => $row['nama_cus']));
            $this->db->trans_commit();
            return $lama->kode_cus;
        }
        $kode = $this->kode_baru();
        $this->db->insert('tbl_customer', $row + array('kode_cus' => $kode, 'kode_akun' => '', 'nama_akun' => '', 'status_akun' => '', 'lawan_kode_akun' => '',
            'lawan_nama_akun' => '', 'dibuat_pada' => date('Y-m-d H:i:s')));
        return $kode;
    }

    public function hapus($id)
    {
        $c = $this->get_id($id);
        if ( ! $c) { $this->error = 'Customer tidak ditemukan.'; return false; }
        $j = $this->hitung_transaksi(array($c->kode_cus));
        if ( ! empty($j[$c->kode_cus])) {
            $t = array(); foreach ($j[$c->kode_cus] as $k => $n) $t[] = $n . ' ' . self::$REF[$k]['label'];
            $this->error = 'Customer masih dipakai di: ' . implode(', ', $t) . '. Gunakan "Gabungkan" untuk memindahkan transaksinya ke customer lain.';
            return false;
        }
        $this->db->delete('tbl_customer', array('id_cus' => (int) $id));
        return $c;
    }

    /** pindahkan semua transaksi $dari ke $ke, lalu hapus customer $dari */
    public function gabung($dari, $ke)
    {
        $a = $this->get($dari); $b = $this->get($ke);
        if ( ! $a || ! $b) { $this->error = 'Pilih dua customer yang valid.'; return false; }
        if ($a->kode_cus === $b->kode_cus) { $this->error = 'Customer asal dan tujuan sama.'; return false; }
        $n = array();
        $this->db->trans_begin();
        foreach ($this->ref() as $k => $r) {
            $set = array($r['kode'] => $b->kode_cus); if ($r['nama'] !== '') $set[$r['nama']] = $b->nama_cus;
            $this->db->where($r['kode'], $a->kode_cus)->update($r['t'], $set);
            if ($this->db->affected_rows() > 0) $n[$k] = $this->db->affected_rows();
        }
        // lengkapi data tujuan yang masih kosong dari data asal
        $isi = array();
        foreach (array('kode_nama', 'detail', 'kelompok', 'alamat', 'kota', 'no_tlp', 'no_fax', 'tlp_person') as $f)
            if (trim((string) $b->$f) === '' && trim((string) $a->$f) !== '') $isi[$f] = $a->$f;
        if ($isi) $this->db->where('kode_cus', $b->kode_cus)->update('tbl_customer', $isi);
        $this->db->delete('tbl_customer', array('kode_cus' => $a->kode_cus));
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); $this->error = 'Gagal menggabungkan, tidak ada perubahan.'; return false; }
        $this->db->trans_commit();
        return array('dari' => $a, 'ke' => $b, 'pindah' => $n);
    }

    /* ==================== kualitas data ==================== */
    public static function normal($s)
    {
        $s = mb_strtoupper(trim((string) $s));
        $s = preg_replace('/^(PT|CV|PO|UD)[\s.]+/u', '', $s);
        return preg_replace('/[^A-Z0-9]/', '', $s);
    }

    /** pasangan customer yang kemungkinan sama (nama mirip) */
    public function duplikat()
    {
        $c = $this->db->select('kode_cus, nama_cus, kota')->order_by('kode_cus')->get('tbl_customer')->result();
        $o = array();
        $n = count($c); $nm = array();
        foreach ($c as $i => $x) $nm[$i] = self::normal($x->nama_cus);
        for ($i = 0; $i < $n; $i++) for ($j = $i + 1; $j < $n; $j++) {
            $a = $nm[$i]; $b = $nm[$j];
            if ($a === '' || $b === '') continue;
            $mirip = $a === $b;
            if ( ! $mirip && min(strlen($a), strlen($b)) >= 5 && (strpos($a, $b) === 0 || strpos($b, $a) === 0)) $mirip = true;
            if ( ! $mirip && abs(strlen($a) - strlen($b)) <= 2 && strlen($a) >= 6 && levenshtein(substr($a, 0, 255), substr($b, 0, 255)) <= max(1, (int) floor(min(strlen($a), strlen($b)) / 12))) $mirip = true;
            if ($mirip) $o[] = array($c[$i], $c[$j]);
            if (count($o) >= 100) break 2;
        }
        $kode = array(); foreach ($o as $p) { $kode[] = $p[0]->kode_cus; $kode[] = $p[1]->kode_cus; }
        $j = $this->hitung_transaksi(array_unique($kode));
        foreach ($o as &$p) foreach ($p as $x) $x->transaksi = isset($j[$x->kode_cus]) ? array_sum($j[$x->kode_cus]) : 0;
        return $o;
    }

    /** nama customer Marketing yang belum terhubung ke master */
    public function belum_terhubung()
    {
        $o = array();
        foreach (array('chasis' => 'tbl_mk_chasis', 'retail' => 'tbl_mk_chasis_retail') as $k => $t) {
            if ( ! $this->db->table_exists($t) || ! $this->db->field_exists('kode_cus', $t)) continue;
            foreach ($this->db->query("SELECT TRIM(nama_customer) AS nama, COUNT(*) AS n FROM $t WHERE (kode_cus = '' OR kode_cus IS NULL) AND TRIM(nama_customer) <> '' GROUP BY TRIM(nama_customer)")->result() as $r) {
                $key = mb_strtoupper($r->nama);
                if ( ! isset($o[$key])) $o[$key] = (object) array('nama' => $r->nama, 'unit' => 0, 'saran' => null);
                $o[$key]->unit += (int) $r->n;
            }
        }
        // saran customer master paling mirip
        $master = $this->db->select('kode_cus, nama_cus, kode_nama')->get('tbl_customer')->result();
        $nm = array(); $alias = array();
        foreach ($master as $m) {
            $nm[$m->kode_cus] = self::normal($m->nama_cus);
            // singkatan: kolom kode_nama & huruf depan tiap kata (PT. SINAR JAYA MEGAH LANGGENG -> SJML)
            $al = array(self::normal($m->kode_nama));
            $kata = preg_split('/[\s.]+/', preg_replace('/^(PT|CV|PO|UD)[\s.]+/i', '', mb_strtoupper(trim($m->nama_cus))), -1, PREG_SPLIT_NO_EMPTY);
            if (count($kata) >= 2) { $ini = ''; foreach ($kata as $w) $ini .= $w[0]; $al[] = preg_replace('/[^A-Z0-9]/', '', $ini); }
            foreach ($al as $a) if (strlen($a) >= 3) $alias[$a] = $m->kode_cus;
        }
        foreach ($o as $x) {
            $a = self::normal(preg_replace('#\s*(/|\(|\bEX\b|\bex\s).*$#i', '', $x->nama)); $best = null; $skor = 0;
            if ($a === '') continue;
            if (isset($alias[$a])) { $best = $alias[$a]; $skor = 90; }
            foreach ($nm as $k => $b) {
                if ($b === '') continue;
                similar_text($a, $b, $pc);
                if (strpos($b, $a) === 0 || strpos($a, $b) === 0) $pc = max($pc, 85);
                if ($pc > $skor) { $skor = $pc; $best = $k; }
            }
            if ($best && $skor >= 70) { foreach ($master as $m) if ($m->kode_cus === $best) $x->saran = array('kode' => $m->kode_cus, 'nama' => $m->nama_cus, 'skor' => round($skor)); }
        }
        usort($o, function ($a, $b) { return $b->unit - $a->unit ?: strcmp($a->nama, $b->nama); });
        return array_values($o);
    }

    /**
     * hubungkan nama lama Marketing: $aksi 'pilih' (ke $kode), 'baru' (buat customer dari nama), 'abaikan' (bukan customer, mis. STOCK)
     */
    public function hubungkan($nama, $aksi, $kode = '', $kelompok = '')
    {
        $nama = trim((string) $nama);
        if ($nama === '') { $this->error = 'Nama kosong.'; return false; }
        if ($aksi === 'pilih') { $c = $this->get($kode); if ( ! $c) { $this->error = 'Pilih customer master.'; return false; } }
        elseif ($aksi === 'baru') {
            $ada = $this->db->where('UPPER(TRIM(nama_cus)) = ' . $this->db->escape(mb_strtoupper($nama)), null, false)->get('tbl_customer')->row();
            if ($ada) $c = $ada;
            else { $k = $this->simpan(array('nama_cus' => $nama, 'kelompok' => $kelompok, 'detail' => 'Dari data Marketing')); if ( ! $k) return false; $c = $this->get($k); }
        } elseif ($aksi !== 'abaikan') { $this->error = 'Aksi tidak dikenal.'; return false; }
        $n = 0;
        foreach (array('tbl_mk_chasis', 'tbl_mk_chasis_retail') as $t) {
            if ( ! $this->db->table_exists($t) || ! $this->db->field_exists('kode_cus', $t)) continue;
            $set = $aksi === 'abaikan' ? array('kode_cus' => self::BUKAN_CUSTOMER) : array('kode_cus' => $c->kode_cus, 'nama_customer' => $c->nama_cus);
            $this->db->where('TRIM(nama_customer) = ' . $this->db->escape($nama), null, false)->group_start()->where('kode_cus', '')->or_where('kode_cus IS NULL', null, false)->group_end()->update($t, $set);
            $n += $this->db->affected_rows();
        }
        return array('n' => $n, 'customer' => isset($c) ? $c : null);
    }

    /** untuk pilihan customer (select2) di modul lain */
    public function cari($q, $batas = 30)
    {
        $q = trim((string) $q);
        $this->db->select('kode_cus, nama_cus, kota, kelompok')->from('tbl_customer');
        if ($q !== '') $this->db->group_start()->like('nama_cus', $q)->or_like('kode_cus', $q)->or_like('kode_nama', $q)->or_like('kota', $q)->group_end();
        return $this->db->order_by('nama_cus')->limit($batas)->get()->result();
    }

    /* ==================== kelompok ==================== */
    public function kelompok_simpan($id, $nama)
    {
        $nama = mb_substr(trim(preg_replace('/\s+/', ' ', (string) $nama)), 0, 40);
        if ($nama === '') { $this->error = 'Nama kelompok wajib diisi.'; return false; }
        $sama = $this->db->where('nama', $nama)->where('id <>', (int) $id)->get('tbl_customer_kelompok')->row();
        if ($sama) { $this->error = 'Kelompok "' . $nama . '" sudah ada.'; return false; }
        if ($id) {
            $l = $this->db->get_where('tbl_customer_kelompok', array('id' => (int) $id))->row();
            if ( ! $l) { $this->error = 'Kelompok tidak ditemukan.'; return false; }
            $this->db->trans_begin();
            $this->db->where('id', (int) $id)->update('tbl_customer_kelompok', array('nama' => $nama));
            $this->db->where('kelompok', $l->nama)->update('tbl_customer', array('kelompok' => $nama));
            $this->db->trans_commit();
            return true;
        }
        $u = (int) $this->db->select_max('urutan')->where('urutan <', 99)->get('tbl_customer_kelompok')->row('urutan');
        $this->db->insert('tbl_customer_kelompok', array('nama' => $nama, 'urutan' => $u + 1));
        return true;
    }

    public function kelompok_hapus($id)
    {
        $l = $this->db->get_where('tbl_customer_kelompok', array('id' => (int) $id))->row();
        if ( ! $l) { $this->error = 'Kelompok tidak ditemukan.'; return false; }
        $n = $this->db->where('kelompok', $l->nama)->count_all_results('tbl_customer');
        if ($n) { $this->error = 'Masih dipakai ' . $n . ' customer. Pindahkan dulu customernya ke kelompok lain.'; return false; }
        $this->db->delete('tbl_customer_kelompok', array('id' => (int) $id));
        return true;
    }

    public function atur_kelompok(array $kode, $kelompok)
    {
        if ( ! $kode) return 0;
        $this->db->where_in('kode_cus', $kode)->update('tbl_customer', array('kelompok' => mb_substr((string) $kelompok, 0, 40)));
        return $this->db->affected_rows();
    }
}
