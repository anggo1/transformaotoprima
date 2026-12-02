<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Riwayat Pengguna (log aktivitas).
 * - Dicatat otomatis dari MY_Controller (setiap halaman yang dibuka & setiap perubahan data)
 *   serta dari Login (masuk, gagal masuk, keluar).
 * - Satu baris ditulis di akhir permintaan, lengkap dengan status berhasil/gagal dan durasi.
 * - Pembersihan otomatis sekali sehari sesuai masa simpan (tbl_log_setting).
 * - Tabel & menu dibuat otomatis saat pertama kali dipakai.
 */
class Riwayat
{
    const TABEL = 'tbl_log_aktivitas';
    const TABEL_SET = 'tbl_log_setting';

    /** pilihan masa simpan (hari) */
    public static $MASA = array(30 => '30 hari', 60 => '60 hari', 90 => '3 bulan', 180 => '6 bulan', 365 => '1 tahun', 730 => '2 tahun', 1825 => '5 tahun');

    public static $KATEGORI = array(
        'login' => array('Masuk', 'fas fa-sign-in-alt', 'success'),
        'logout' => array('Keluar', 'fas fa-sign-out-alt', 'secondary'),
        'login_gagal' => array('Gagal masuk', 'fas fa-user-lock', 'danger'),
        'lihat' => array('Buka halaman', 'far fa-eye', 'light'),
        'tambah' => array('Tambah / simpan', 'fas fa-plus', 'primary'),
        'ubah' => array('Ubah', 'fas fa-pen', 'info'),
        'hapus' => array('Hapus', 'fas fa-trash-alt', 'danger'),
        'batal' => array('Batal / void', 'fas fa-ban', 'danger'),
        'approval' => array('Approval / posting', 'fas fa-check-double', 'warning'),
        'cetak' => array('Cetak', 'fas fa-print', 'secondary'),
        'ekspor' => array('Ekspor / unduh', 'fas fa-file-export', 'secondary'),
        'impor' => array('Impor / unggah', 'fas fa-file-import', 'secondary'),
        'proses' => array('Proses', 'fas fa-cog', 'info'),
        'sistem' => array('Sistem', 'fas fa-robot', 'dark'),
    );

    private static $DEFAULT_SET = array('simpan_hari' => '90', 'catat_halaman' => 'Y', 'log_error_hari' => '30', 'terakhir_bersih' => '', 'hasil_bersih' => '');

    protected $CI;
    private $siap = null;
    private $set = null;
    private $tunda = null;   // data yang ditulis saat permintaan selesai

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    /* ======================================================================
       Skema (dibuat otomatis) & pengaturan
       ====================================================================== */
    public function siap()
    {
        if ($this->siap !== null) return $this->siap;
        $db = $this->CI->db;
        if (empty($db->conn_id)) return $this->siap = false;
        if ($db->table_exists(self::TABEL) && $db->table_exists(self::TABEL_SET)) return $this->siap = true;
        $dbg = $db->db_debug; $db->db_debug = false;
        $db->query("CREATE TABLE IF NOT EXISTS " . self::TABEL . " (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            waktu DATETIME NOT NULL,
            id_user INT NOT NULL DEFAULT 0, username VARCHAR(50) NOT NULL DEFAULT '', nama VARCHAR(80) NOT NULL DEFAULT '',
            id_level INT NOT NULL DEFAULT 0, nama_level VARCHAR(60) NOT NULL DEFAULT '', lokasi VARCHAR(40) NOT NULL DEFAULT '',
            kategori VARCHAR(20) NOT NULL DEFAULT 'lihat', modul VARCHAR(60) NOT NULL DEFAULT '', nama_menu VARCHAR(80) NOT NULL DEFAULT '', aksi VARCHAR(60) NOT NULL DEFAULT '',
            keterangan VARCHAR(255) NOT NULL DEFAULT '', ref VARCHAR(100) NOT NULL DEFAULT '',
            metode VARCHAR(8) NOT NULL DEFAULT 'GET', url VARCHAR(255) NOT NULL DEFAULT '', data MEDIUMTEXT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'berhasil', pesan VARCHAR(255) NOT NULL DEFAULT '', kode_http SMALLINT NOT NULL DEFAULT 200, durasi_ms INT NOT NULL DEFAULT 0,
            ip VARCHAR(45) NOT NULL DEFAULT '', perangkat VARCHAR(60) NOT NULL DEFAULT '', user_agent VARCHAR(255) NOT NULL DEFAULT '',
            PRIMARY KEY (id), KEY idx_la_waktu (waktu), KEY idx_la_user (id_user, waktu), KEY idx_la_kat (kategori, waktu), KEY idx_la_modul (modul, waktu)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $db->query("CREATE TABLE IF NOT EXISTS " . self::TABEL_SET . " (kunci VARCHAR(40) NOT NULL PRIMARY KEY, nilai VARCHAR(255) NOT NULL DEFAULT '') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $this->pasang_menu();
        $db->db_debug = $dbg;
        $db->data_cache = array();
        return $this->siap = ($db->table_exists(self::TABEL) && $db->table_exists(self::TABEL_SET));
    }

    /** menu "Riwayat Pengguna" di Management User; hak akses disalin dari Daftar Pengguna */
    private function pasang_menu()
    {
        $db = $this->CI->db;
        if ($db->get_where('tbl_submenu', array('link' => 'RiwayatPengguna'), 1)->row()) return;
        $ref = $db->query("SELECT id_submenu, id_menu FROM tbl_submenu WHERE link IN ('user','userlevel') ORDER BY FIELD(link,'user','userlevel') LIMIT 1")->row();
        if ( ! $ref) return;
        $urut = (int) $db->select_max('urutan')->get_where('tbl_submenu', array('id_menu' => $ref->id_menu))->row('urutan');
        $db->insert('tbl_submenu', array('nama_submenu' => 'Riwayat Pengguna', 'link' => 'RiwayatPengguna', 'icon' => 'fas fa-history',
            'id_menu' => $ref->id_menu, 'is_active' => 'Y', 'urutan' => $urut + 1));
        $baru = (int) $db->insert_id();
        if ($baru) $db->query("INSERT INTO tbl_akses_submenu (id_level, id_submenu, view_level, add_level, edit_level, delete_level, print_level, upload_level)
            SELECT id_level, ?, view_level, add_level, edit_level, delete_level, print_level, upload_level FROM tbl_akses_submenu WHERE id_submenu = ?", array($baru, $ref->id_submenu));
        if (isset($this->CI->session)) $this->CI->session->unset_userdata(array('menu_cache', 'menu_cache_level', 'menu_cache_time'));
    }

    public function setting($k = null)
    {
        if ($this->set === null) {
            $this->set = self::$DEFAULT_SET;
            if ($this->siap()) foreach ($this->CI->db->get(self::TABEL_SET)->result() as $r) $this->set[$r->kunci] = (string) $r->nilai;
        }
        return $k === null ? $this->set : (isset($this->set[$k]) ? $this->set[$k] : '');
    }

    public function simpan_setting(array $v)
    {
        if ( ! $this->siap()) return false;
        foreach ($v as $k => $x) {
            if ( ! array_key_exists($k, self::$DEFAULT_SET)) continue;
            $this->CI->db->replace(self::TABEL_SET, array('kunci' => $k, 'nilai' => (string) $x));
            $this->set[$k] = (string) $x;
        }
        return true;
    }

    /* ======================================================================
       Pencatatan
       ====================================================================== */

    /** golongkan method controller menjadi kategori aktivitas */
    public static function golongkan($method, $metode)
    {
        $m = strtolower((string) $method);
        if (preg_match('/^(delete|hapus|del|remove|buang)/', $m)) return 'hapus';
        if (preg_match('/(batal|cancel|void|reject|tolak)/', $m)) return 'batal';
        if (preg_match('/(approv|setuju|otoris|verifik|posting|unposting|tutup_?buku|kunci)/', $m)) return 'approval';
        if (preg_match('/^(cetak|print|pdf|struk|label)/', $m)) return 'cetak';
        if (preg_match('/(export|ekspor|excel|download|unduh|csv)/', $m)) return 'ekspor';
        if (preg_match('/(impor|import|upload|unggah)/', $m)) return 'impor';
        if (preg_match('/^(prosesu|update|edit|ubah|rev|ganti|reset|terapkan)/', $m)) return 'ubah';
        if (preg_match('/^(prosest|add|tambah|insert|simpan|save|input|create|store|baru)/', $m)) return 'tambah';
        if (preg_match('/^(index|show|tampil|detail|list|ajax|view|cari|search|get|data|load|info|cek|daftar|kartu|lihat|json|select|riwayat|umur|neraca|buku|mutasi|ringkas|nav|form|preview|pratinjau|hitung|cek)/', $m)) return 'lihat';
        return $metode === 'GET' ? 'lihat' : 'proses';
    }

    /**
     * Dipanggil MY_Controller di setiap permintaan pengguna yang sudah login.
     * Halaman / data yang hanya dibaca lewat AJAX (tabel, pencarian) tidak dicatat agar riwayat tetap ringkas.
     */
    public function catat_permintaan()
    {
        $in = $this->CI->input; $rt = $this->CI->router;
        $metode = strtoupper((string) $in->method());
        $ajax = $in->is_ajax_request();
        $modul = (string) $rt->fetch_class(); $aksi = (string) $rt->fetch_method();
        if ($metode === 'POST' && $in->post('draw') !== null && $in->post('length') !== null) return; // permintaan isi tabel DataTables
        if (in_array(strtolower($modul), array('riwayatpengguna'), true) && $aksi !== 'index' && $aksi !== 'simpan_setting' && $aksi !== 'ekspor') return;
        $kat = self::golongkan($aksi, $metode);
        if ($kat === 'lihat') {
            if ($ajax || $metode !== 'GET') return;
            if ( ! $this->siap() || $this->setting('catat_halaman') !== 'Y') return;
        }
        $this->tunda(array('kategori' => $kat, 'modul' => $modul, 'aksi' => $aksi, 'metode' => $metode));
    }

    /** simpan untuk ditulis saat permintaan selesai (status & durasi sudah diketahui) */
    public function tunda(array $d)
    {
        if ($this->tunda === null) register_shutdown_function(array($this, '_tulis'));
        $this->tunda = $d;
    }

    /** catat langsung (mis. masuk / keluar / sistem) */
    public function catat($kategori, $keterangan, array $tambahan = array())
    {
        if ( ! $this->siap()) return;
        $row = $this->susun(array('kategori' => $kategori, 'keterangan' => $keterangan) + $tambahan);
        $this->insert($row);
    }

    /** @internal shutdown */
    public function _tulis()
    {
        if ( ! $this->tunda) return;
        $d = $this->tunda; $this->tunda = false;
        try {
            if ( ! $this->siap()) return;
            $kode = (int) http_response_code(); if ($kode <= 0) $kode = 200;
            $status = $kode >= 400 ? 'gagal' : 'berhasil'; $pesan = '';
            // baca balasan JSON (bila ada) untuk menentukan berhasil / gagal
            $out = '';
            if (isset($this->CI->output->final_output) && is_string($this->CI->output->final_output)) $out = $this->CI->output->final_output;
            if ($out === '' && ob_get_level() > 0) $out = (string) ob_get_contents();
            $out = ltrim(substr($out, 0, 20000));
            if ($out !== '' && ($out[0] === '{' || $out[0] === '[')) {
                $j = json_decode($out, true);
                if (is_array($j)) {
                    if ((isset($j['status']) && ($j['status'] === false || $j['status'] === 'false' || $j['status'] === 0 || $j['status'] === 'error'))
                        || ( ! empty($j['error']) && $j['error'] !== false) || (isset($j['success']) && $j['success'] === false)) $status = 'gagal';
                    foreach (array('pesan', 'message', 'msg') as $k) if (isset($j[$k]) && is_string($j[$k])) { $pesan = $j[$k]; break; }
                }
            }
            $e = error_get_last();
            if ($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) { $status = 'gagal'; $pesan = 'Error sistem: ' . $e['message']; $kode = 500; }
            $d += array('status' => $status, 'pesan' => $pesan, 'kode_http' => $kode);
            $this->insert($this->susun($d));
            $this->bersih_otomatis();
        } catch (\Throwable $t) {
            log_message('error', 'Riwayat: ' . $t->getMessage());
        }
    }

    private function insert(array $row)
    {
        $db = $this->CI->db; $dbg = $db->db_debug; $db->db_debug = false;
        $db->insert(self::TABEL, $row);
        $db->db_debug = $dbg;
    }

    /** lengkapi baris: pengguna, menu, referensi dokumen, data input (disamarkan), perangkat */
    private function susun(array $d)
    {
        $CI = $this->CI; $s = $CI->session; $in = $CI->input;
        $modul = isset($d['modul']) ? $d['modul'] : (string) $CI->router->fetch_class();
        $aksi = isset($d['aksi']) ? $d['aksi'] : (string) $CI->router->fetch_method();
        $metode = isset($d['metode']) ? $d['metode'] : strtoupper((string) $in->method());
        $kat = isset($d['kategori']) ? $d['kategori'] : 'proses';
        $menu = $this->nama_menu($modul);
        $data = isset($d['data']) ? $d['data'] : ($metode === 'POST' ? $this->samarkan((array) $in->post()) : array());
        if ( ! empty($_FILES)) foreach ($_FILES as $k => $f) $data['[berkas] ' . $k] = is_array($f['name']) ? implode(', ', array_filter($f['name'])) : (string) $f['name'];
        $q = (array) $in->get(); if ($q) $data['[query]'] = $this->samarkan($q);
        $ref = isset($d['ref']) ? $d['ref'] : $this->cari_ref($data, $CI->uri->segment_array());
        $ket = isset($d['keterangan']) ? $d['keterangan'] : $this->kalimat($kat, $menu !== '' ? $menu : $modul, $aksi, $ref);
        $ua = (string) $in->user_agent();
        $mulai = isset($_SERVER['REQUEST_TIME_FLOAT']) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime(true);
        $lv = isset($d['id_level']) ? (int) $d['id_level'] : (int) $s->userdata('id_level');
        $json = $data ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) : null;
        if ($json !== null && strlen($json) > 60000) $json = substr($json, 0, 60000) . '…';
        return array(
            'waktu' => date('Y-m-d H:i:s'),
            'id_user' => isset($d['id_user']) ? (int) $d['id_user'] : (int) $s->userdata('id_user'),
            'username' => mb_substr(isset($d['username']) ? $d['username'] : (string) $s->userdata('username'), 0, 50),
            'nama' => mb_substr(isset($d['nama']) ? $d['nama'] : (string) $s->userdata('full_name'), 0, 80),
            'id_level' => $lv,
            'nama_level' => mb_substr(isset($d['nama_level']) && $d['nama_level'] !== '' ? $d['nama_level'] : $this->nama_level($lv), 0, 60),
            'lokasi' => mb_substr(isset($d['lokasi']) ? $d['lokasi'] : (string) $s->userdata('lokasi'), 0, 40),
            'kategori' => mb_substr($kat, 0, 20), 'modul' => mb_substr($modul, 0, 60), 'nama_menu' => mb_substr($menu, 0, 80), 'aksi' => mb_substr($aksi, 0, 60),
            'keterangan' => mb_substr($ket, 0, 255), 'ref' => mb_substr((string) $ref, 0, 100),
            'metode' => $metode, 'url' => mb_substr((string) $CI->uri->uri_string(), 0, 255), 'data' => $json,
            'status' => isset($d['status']) ? $d['status'] : 'berhasil', 'pesan' => mb_substr(strip_tags(isset($d['pesan']) ? (string) $d['pesan'] : ''), 0, 255),
            'kode_http' => isset($d['kode_http']) ? (int) $d['kode_http'] : 200,
            'durasi_ms' => (int) round((microtime(true) - $mulai) * 1000),
            'ip' => mb_substr((string) $in->ip_address(), 0, 45), 'perangkat' => self::perangkat($ua), 'user_agent' => mb_substr($ua, 0, 255),
        );
    }

    private function nama_level($id)
    {
        static $c = array();
        if ( ! $id) return '';
        if ( ! isset($c[$id])) { $r = $this->CI->db->select('nama_level')->get_where('tbl_userlevel', array('id_level' => $id), 1)->row(); $c[$id] = $r ? (string) $r->nama_level : ''; }
        return $c[$id];
    }

    private function nama_menu($modul)
    {
        static $peta = null;
        $k = strtolower($modul);
        if ($k === 'login') return 'Login';
        if ($k === 'tampilan') return 'Tampilan & Bahasa';
        if ($peta === null) {
            $peta = array();
            foreach ($this->CI->db->select('nama_submenu, link')->get('tbl_submenu')->result() as $r) {
                $l = strtolower(trim((string) $r->link, '/')); if ($l === '' || $l === '#') continue;
                $l = explode('/', $l)[0]; if ( ! isset($peta[$l])) $peta[$l] = (string) $r->nama_submenu;
            }
            foreach ($this->CI->db->select('nama_menu, link')->get('tbl_menu')->result() as $r) {
                $l = strtolower(trim((string) $r->link, '/')); if ($l !== '' && $l !== '#' && ! isset($peta[$l])) $peta[$l] = (string) $r->nama_menu;
            }
        }
        return isset($peta[$k]) ? $peta[$k] : trim(preg_replace('/(?<!^)([A-Z])/', ' $1', ucfirst($modul)));
    }

    private function kalimat($kat, $menu, $aksi, $ref)
    {
        $kata = array('lihat' => 'Membuka', 'tambah' => 'Menyimpan data di', 'ubah' => 'Mengubah data di', 'hapus' => 'Menghapus data di',
            'batal' => 'Membatalkan / void di', 'approval' => 'Approval / posting di', 'cetak' => 'Mencetak dari', 'ekspor' => 'Mengekspor / mengunduh dari',
            'impor' => 'Mengimpor / mengunggah ke', 'proses' => 'Memproses di');
        $k = isset($kata[$kat]) ? $kata[$kat] : 'Aktivitas di';
        return $k . ' ' . $menu . ($aksi !== '' && $aksi !== 'index' ? ' (' . $aksi . ')' : '') . ($ref !== '' ? ' · ' . $ref : '');
    }

    /** nomor dokumen yang paling mungkin dari data input / URL */
    private function cari_ref(array $data, array $seg)
    {
        $kunci = array('no_wo', 'wo_no', 'no_spk', 'spk', 'no_po', 'po_no', 'nopo', 'no_invoice', 'no_faktur', 'no_kwitansi', 'no_jurnal', 'no_bukti', 'no_rangka',
            'chasis', 'vin', 'part_number', 'kode_part', 'no_part', 'kode_cus', 'kode_akun', 'username', 'nama', 'id');
        $flat = array_change_key_case($data, CASE_LOWER);
        foreach ($kunci as $k) if (isset($flat[$k]) && is_scalar($flat[$k]) && trim((string) $flat[$k]) !== '' && (string) $flat[$k] !== '***')
            return strtoupper($k) . ': ' . mb_substr(trim((string) $flat[$k]), 0, 80);
        $sisa = array_slice(array_values($seg), 2);
        return $sisa ? 'ID: ' . mb_substr(urldecode(implode('/', $sisa)), 0, 80) : '';
    }

    /** samarkan kata sandi / token, potong nilai panjang */
    public function samarkan(array $a, $dalam = 0)
    {
        $o = array(); $n = 0;
        foreach ($a as $k => $v) {
            if (++$n > 80) { $o['…'] = (count($a) - 80) . ' isian lain'; break; }
            if (preg_match('/(pass|pwd|sandi|token|csrf|secret|otp|pin$)/i', (string) $k)) { $o[$k] = '***'; continue; }
            if (is_array($v)) $o[$k] = $dalam < 3 ? $this->samarkan($v, $dalam + 1) : '[…]';
            else { $v = (string) $v; $o[$k] = mb_strlen($v) > 500 ? mb_substr($v, 0, 500) . '…' : $v; }
        }
        return $o;
    }

    public static function perangkat($ua)
    {
        $ua = (string) $ua; if ($ua === '') return '';
        $os = preg_match('/Android/i', $ua) ? 'Android' : (preg_match('/iPhone|iPad|iPod/i', $ua) ? 'iOS' : (preg_match('/Windows/i', $ua) ? 'Windows'
            : (preg_match('/Mac OS X|Macintosh/i', $ua) ? 'macOS' : (preg_match('/Linux/i', $ua) ? 'Linux' : 'Lainnya'))));
        $br = preg_match('/; wv\)|Version\/[\d.]+ Chrome.*Mobile/i', $ua) ? 'Aplikasi' : (preg_match('/Edg\//', $ua) ? 'Edge' : (preg_match('/OPR\//', $ua) ? 'Opera'
            : (preg_match('/Chrome\//', $ua) ? 'Chrome' : (preg_match('/Firefox\//', $ua) ? 'Firefox' : (preg_match('/Safari\//', $ua) ? 'Safari' : 'Browser')))));
        $hp = preg_match('/Mobile|Android|iPhone/i', $ua) ? 'HP' : 'Komputer';
        return $hp . ' · ' . $os . ' · ' . $br;
    }

    /* ======================================================================
       Pembersihan
       ====================================================================== */

    /** sekali sehari: hapus riwayat lebih lama dari masa simpan + file log error sistem lama */
    public function bersih_otomatis($paksa = false)
    {
        if ( ! $this->siap()) return null;
        $hari = date('Y-m-d');
        if ( ! $paksa && $this->setting('terakhir_bersih') === $hari) return null;
        $db = $this->CI->db;
        // kunci sederhana agar tidak berjalan bersamaan di dua permintaan
        $dbg = $db->db_debug; $db->db_debug = false;
        $db->query("INSERT INTO " . self::TABEL_SET . " (kunci, nilai) VALUES ('terakhir_bersih', ?) ON DUPLICATE KEY UPDATE nilai = IF(nilai = ?, nilai, VALUES(nilai))", array($hari, $hari));
        $ubah = $db->affected_rows();
        $db->db_debug = $dbg;
        if ( ! $paksa && $ubah === 0) return null;
        $this->set['terakhir_bersih'] = $hari;

        $masa = max(7, (int) $this->setting('simpan_hari'));
        $batas = date('Y-m-d 00:00:00', strtotime('-' . $masa . ' days'));
        $jml = $this->hapus_sebelum($batas);
        $file = $this->bersih_log_error(max(1, (int) $this->setting('log_error_hari')));
        $hasil = date('d-m-Y H:i') . ': ' . number_format($jml, 0, ',', '.') . ' riwayat (sebelum ' . date('d-m-Y', strtotime($batas)) . ') & ' . $file . ' file log error dihapus';
        $this->simpan_setting(array('hasil_bersih' => $hasil));
        if ($jml > 0 || $file > 0)
            $this->catat('sistem', 'Pembersihan otomatis: ' . number_format($jml, 0, ',', '.') . ' riwayat lebih lama dari ' . $masa . ' hari dan ' . $file . ' file log error dihapus',
                array('modul' => 'RiwayatPengguna', 'aksi' => 'bersih_otomatis', 'metode' => 'AUTO', 'data' => array('batas' => $batas, 'masa_simpan_hari' => $masa, 'baris_dihapus' => $jml, 'file_log_dihapus' => $file)));
        return array($jml, $file);
    }

    /** hapus bertahap (per 5.000 baris) agar tabel tidak terkunci lama */
    public function hapus_sebelum($batas, $sampai = null)
    {
        $db = $this->CI->db; $total = 0;
        for ($i = 0; $i < 400; $i++) {
            $sql = 'DELETE FROM ' . self::TABEL . ' WHERE waktu < ?' . ($sampai ? ' AND waktu >= ?' : '') . ' LIMIT 5000';
            $db->query($sql, $sampai ? array($batas, $sampai) : array($batas));
            $n = $db->affected_rows(); $total += $n;
            if ($n < 5000) break;
        }
        return $total;
    }

    /** hapus file application/logs/log-YYYY-MM-DD.php yang lebih lama dari $hari */
    public function bersih_log_error($hari)
    {
        $dir = APPPATH . 'logs' . DIRECTORY_SEPARATOR; $n = 0;
        $batas = date('Y-m-d', strtotime('-' . (int) $hari . ' days'));
        foreach ((array) glob($dir . 'log-*.php') as $f) {
            if (preg_match('/log-(\d{4}-\d{2}-\d{2})\.php$/', $f, $m) && $m[1] < $batas && @unlink($f)) $n++;
        }
        return $n;
    }

    public function info_log_error()
    {
        $f = (array) glob(APPPATH . 'logs' . DIRECTORY_SEPARATOR . 'log-*.php'); $b = 0;
        foreach ($f as $x) $b += (int) @filesize($x);
        return array(count($f), $b);
    }
}
