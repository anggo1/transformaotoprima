<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Preferensi tampilan & bahasa per pengguna.
 * Disimpan di tbl_user_preferensi (id_user, data JSON). Baris id_user = 0 adalah
 * default sistem (diatur Super Admin) yang dipakai semua pengguna yang belum mengatur sendiri.
 */
class Preferensi
{
    const TABEL = 'tbl_user_preferensi';

    public static $DEFAULT = array(
        'bahasa'    => 'id',        // id | en
        'gaya'      => 'sinar',     // sinar (gaya Sinar Express) | klasik (tema TOP lama)
        'tema'      => 'terang',    // terang | gelap | otomatis
        'aksen'     => 'sx',
        'sidebar'   => 'glassy',    // glassy | gelap | terang | aksen
        'warna_menu' => 'salju',    // warna gradasi menu glassy
        'kepadatan' => 'nyaman',    // nyaman | ringkas
        'huruf'     => 'sedang',    // kecil | sedang | besar
        'font'      => 'inter',     // inter | jakarta | sistem | bulat | serif
        'tebal'     => 'N',
        'kartu'     => 'bersih',    // bersih | floating | aqua | neon
        'animasi'   => 'Y',         // Y = animasi halus         // Y = judul, angka & tombol ditebalkan
        'sidebar_mini' => 'N',      // Y = sidebar diciutkan saat membuka aplikasi
        'kelompok_menu' => 'Y',     // Y = tampilkan judul kelompok menu di sidebar
        'nav_hp'    => 'Y',         // Y = navigasi bawah di HP / aplikasi
        'huruf_hp'  => 'ikut',      // ikut | sedang | besar  (khusus layar < 992 px)
        'kepadatan_hp' => 'ikut',   // ikut | ringkas
        'favorit'   => array(),     // daftar link submenu yang disematkan
    );

    /** warna aksen: kode => [label, utama, gelap, muda, rgb] */
    public static $AKSEN = array(
        'sx'      => array('Biru Sinar', '#2563eb', '#1d4ed8', '#eef3ff', '37,99,235'),
        'petrol'  => array('Petrol', '#0e7c86', '#0b6a73', '#e7f4f5', '14,124,134'),
        'biru'    => array('Biru Korporat', '#1d5fd1', '#174ea9', '#e8f0fd', '29,95,209'),
        'indigo'  => array('Indigo', '#4f46e5', '#4338ca', '#eef0ff', '79,70,229'),
        'ungu'    => array('Ungu Anggur', '#7c3aed', '#6d28d9', '#f3edff', '124,58,237'),
        'hijau'   => array('Hijau Zamrud', '#0f8a5f', '#0c714e', '#e6f5ef', '15,138,95'),
        'emas'    => array('Emas', '#b7791f', '#975a16', '#fbf3e4', '183,121,31'),
        'merah'   => array('Merah Marun', '#b42335', '#951c2b', '#fbe9eb', '180,35,53'),
        'cyan'    => array('Cyan', '#0891b2', '#0e7490', '#e6f6fa', '8,145,178'),
        'lime'    => array('Hijau Daun', '#65a30d', '#4d7c0f', '#f0f7e6', '101,163,13'),
        'oranye'  => array('Oranye', '#ea580c', '#c2410c', '#fff1e8', '234,88,12'),
        'mawar'   => array('Mawar', '#e11d48', '#be123c', '#fdecef', '225,29,72'),
        'grafit'  => array('Grafit', '#3f4a5a', '#2d3643', '#eef0f3', '63,74,90'),
    );

    public static $PILIHAN = array(
        'bahasa' => array('id', 'en'), 'gaya' => array('sinar', 'klasik'), 'tema' => array('terang', 'gelap', 'otomatis'),
        'sidebar' => array('glassy', 'gelap', 'terang', 'aksen'), 'warna_menu' => array('salju', 'samudra', 'violet', 'senja', 'hutan', 'malam'),
        'kepadatan' => array('nyaman', 'ringkas'), 'huruf' => array('kecil', 'sedang', 'besar'),
        'font' => array('inter', 'jakarta', 'sistem', 'bulat', 'serif'), 'tebal' => array('Y', 'N'), 'kartu' => array('bersih', 'floating', 'aqua', 'neon'), 'animasi' => array('Y', 'N'),
        'sidebar_mini' => array('Y', 'N'), 'kelompok_menu' => array('Y', 'N'),
        'nav_hp' => array('Y', 'N'), 'huruf_hp' => array('ikut', 'sedang', 'besar'), 'kepadatan_hp' => array('ikut', 'ringkas'),
    );

    /** warna gradasi menu glassy: kode => [label, warna atas, warna bawah] */
    public static $WARNA_MENU = array(
        'salju'   => array('Salju', '#eef2fb', '#dfe6f5'),
        'samudra' => array('Samudra', '#1e3a8a', '#2563eb'),
        'violet'  => array('Violet', '#4c1d95', '#7c3aed'),
        'senja'   => array('Senja', '#9a3412', '#be185d'),
        'hutan'   => array('Hutan', '#064e3b', '#0f766e'),
        'malam'   => array('Malam', '#0b1324', '#1e293b'),
    );

    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    public function tabel_ada()
    {
        return $this->CI->db->table_exists(self::TABEL);
    }

    public function buat_tabel()
    {
        if ($this->tabel_ada()) return true;
        $sql = 'CREATE TABLE IF NOT EXISTS ' . self::TABEL . ' (id_user INT NOT NULL PRIMARY KEY, data TEXT, updated_at DATETIME NULL)';
        $this->CI->db->query($sql);
        $this->CI->db->data_cache = array();
        return $this->tabel_ada();
    }

    private function baca($idUser)
    {
        $r = $this->CI->db->get_where(self::TABEL, array('id_user' => (int) $idUser), 1)->row();
        if ( ! $r || $r->data === null || $r->data === '') return array();
        $d = json_decode($r->data, true);
        return is_array($d) ? $d : array();
    }

    /** preferensi efektif: bawaan <- default sistem <- milik user */
    public function get($idUser)
    {
        $p = self::$DEFAULT;
        if ($this->tabel_ada()) {
            $p = $this->bersihkan(array_merge($p, $this->baca(0)));
            if ((int) $idUser > 0) $p = $this->bersihkan(array_merge($p, $this->baca($idUser)));
        }
        return $p;
    }

    public function default_sistem()
    {
        return $this->bersihkan(array_merge(self::$DEFAULT, $this->tabel_ada() ? $this->baca(0) : array()));
    }

    public function bersihkan(array $p)
    {
        $o = self::$DEFAULT;
        foreach (self::$PILIHAN as $k => $ok) if (isset($p[$k]) && in_array((string) $p[$k], $ok, true)) $o[$k] = (string) $p[$k];
        if (isset($p['aksen']) && isset(self::$AKSEN[$p['aksen']])) $o['aksen'] = $p['aksen'];
        if (isset($p['favorit']) && is_array($p['favorit'])) {
            $f = array();
            foreach ($p['favorit'] as $l) { $l = trim((string) $l); if ($l !== '' && $l !== '#' && strlen($l) < 120 && ! in_array($l, $f, true)) $f[] = $l; }
            $o['favorit'] = array_slice($f, 0, 12);
        }
        return $o;
    }

    /**
     * Simpan pilihan pengguna. Yang disimpan hanya pilihan yang BERBEDA dari default
     * Administrator (+ menu favorit), sehingga pilihan lain tetap mengikuti default
     * bila default diubah. Mengembalikan preferensi efektif (lengkap).
     */
    public function simpan($idUser, array $p)
    {
        if ( ! $this->buat_tabel()) return false;
        $p = $this->bersihkan($p);
        $def = $this->default_sistem();
        $simpan = array();
        foreach ($p as $k => $v) if ($k === 'favorit' || ! isset($def[$k]) || $def[$k] !== $v) $simpan[$k] = $v;
        $row = array('data' => json_encode($simpan), 'updated_at' => date('Y-m-d H:i:s'));
        $ada = $this->CI->db->where('id_user', (int) $idUser)->count_all_results(self::TABEL);
        if ($ada) $this->CI->db->where('id_user', (int) $idUser)->update(self::TABEL, $row);
        else $this->CI->db->insert(self::TABEL, $row + array('id_user' => (int) $idUser));
        return $p;
    }

    public function hapus($idUser)
    {
        if ($this->tabel_ada()) $this->CI->db->where('id_user', (int) $idUser)->delete(self::TABEL);
    }

    /* ---------- default untuk semua pengguna (baris id_user = 0) ---------- */
    /** simpan default + siapa/kapan; $paksa = pilihan pribadi semua pengguna dihapus (favorit tetap) */
    public function simpan_default(array $p, $oleh, $paksa = false)
    {
        if ( ! $this->buat_tabel()) return false;
        $p = $this->bersihkan($p); $p['favorit'] = array();
        $d = $p + array('_oleh' => mb_substr((string) $oleh, 0, 60), '_waktu' => date('Y-m-d H:i:s'));
        // tanda "diterapkan ke semua": dipakai browser pengguna untuk melupakan posisi menu samping tersimpan
        $lama = $this->baca(0);
        if ($paksa) $d['_paksa'] = date('YmdHis');
        elseif ( ! empty($lama['_paksa'])) $d['_paksa'] = (string) $lama['_paksa'];
        $row = array('data' => json_encode($d), 'updated_at' => date('Y-m-d H:i:s'));
        $db = $this->CI->db;
        if ($db->where('id_user', 0)->count_all_results(self::TABEL)) $db->where('id_user', 0)->update(self::TABEL, $row);
        else $db->insert(self::TABEL, $row + array('id_user' => 0));
        if ($paksa) {
            // sisakan hanya menu favorit milik tiap pengguna; sisanya mengikuti default
            foreach ($db->select('id_user, data')->where('id_user >', 0)->get(self::TABEL)->result() as $r) {
                $u = json_decode((string) $r->data, true);
                $fav = is_array($u) && isset($u['favorit']) && is_array($u['favorit']) ? array_values($u['favorit']) : array();
                $db->where('id_user', (int) $r->id_user)->update(self::TABEL, array('data' => json_encode(array('favorit' => $fav)), 'updated_at' => date('Y-m-d H:i:s')));
            }
        }
        return $p;
    }

    /** simpan hanya menu favorit (pilihan tampilan lain tetap mengikuti default) */
    public function simpan_favorit($idUser, array $fav)
    {
        if ( ! $this->buat_tabel()) return false;
        $f = $this->bersihkan(array('favorit' => $fav))['favorit'];
        $this->hapus($idUser);
        $this->CI->db->insert(self::TABEL, array('id_user' => (int) $idUser, 'data' => json_encode(array('favorit' => $f)), 'updated_at' => date('Y-m-d H:i:s')));
        return true;
    }

    /** hapus default admin: semua pengguna kembali ke bawaan sistem */
    public function reset_default()
    {
        if ( ! $this->tabel_ada()) return;
        $this->CI->db->where('id_user', 0)->update(self::TABEL, array('data' => json_encode(array('_reset' => 1)), 'updated_at' => date('Y-m-d H:i:s')));
    }

    /** info default saat ini untuk panel admin */
    public function info_default()
    {
        $r = $this->tabel_ada() ? $this->CI->db->get_where(self::TABEL, array('id_user' => 0), 1)->row() : null;
        $d = $r ? json_decode((string) $r->data, true) : array();
        $diatur = is_array($d) && count(array_diff(array_keys($d), array('_reset', '_oleh', '_waktu', 'favorit'))) > 0;
        return array('diatur' => $diatur, 'oleh' => $diatur ? (string) ($d['_oleh'] ?? '') : '', 'waktu' => $diatur ? (string) ($d['_waktu'] ?? ($r ? $r->updated_at : '')) : '',
            'p' => $this->default_sistem());
    }

    /** cap waktu perubahan default terakhir (untuk menyegarkan pilihan di sesi yang sedang berjalan) */
    public function versi_default()
    {
        if ( ! $this->tabel_ada()) return '';
        // sidik isi + waktu: tetap terdeteksi walau default disimpan dua kali dalam detik yang sama
        $r = $this->CI->db->select('data, updated_at')->get_where(self::TABEL, array('id_user' => 0), 1)->row();
        return $r ? md5((string) $r->data . '|' . (string) $r->updated_at) : '';
    }

    /** cap waktu terakhir default "diterapkan ke semua pengguna" ('' bila belum pernah) */
    public function versi_paksa()
    {
        if ( ! $this->tabel_ada()) return '';
        $d = $this->baca(0);
        return isset($d['_paksa']) ? (string) $d['_paksa'] : '';
    }

    /* ==========================================================================
       Navigasi bawah HP (menu mengambang) per level pengguna
       Tabel tbl_nav_hp_level: id_level, data JSON [{k,label}], maks 5 tombol.
       k = "act:beranda|favorit|cari|tampilan|menu" atau "link:<link submenu>".
       Tombol ke-3 tampil sebagai tombol bulat di tengah.
       ========================================================================== */
    const TABEL_NAV = 'tbl_nav_hp_level';

    public static $NAV_AKSI = array(
        'beranda'  => array('Beranda', 'Home', 'fas fa-home'),
        'favorit'  => array('Favorit', 'Favorites', 'fas fa-star'),
        'cari'     => array('Cari menu', 'Search', 'fas fa-search'),
        'tampilan' => array('Tampilan', 'Display', 'fas fa-palette'),
        'menu'     => array('Menu', 'Menu', 'fas fa-bars'),
        'keluar'   => array('Keluar', 'Log out', 'fas fa-sign-out-alt'),
    );

    /** susunan bawaan (bila level belum diatur) */
    public static function nav_bawaan()
    {
        return array(array('k' => 'act:beranda', 'label' => ''), array('k' => 'act:favorit', 'label' => ''), array('k' => 'act:cari', 'label' => ''),
            array('k' => 'act:tampilan', 'label' => ''), array('k' => 'act:menu', 'label' => ''));
    }

    public function nav_tabel()
    {
        $db = $this->CI->db;
        if ($db->table_exists(self::TABEL_NAV)) return true;
        $db->query('CREATE TABLE IF NOT EXISTS ' . self::TABEL_NAV . ' (id_level INT NOT NULL PRIMARY KEY, data TEXT, updated_at DATETIME NULL)');
        $db->data_cache = array();
        return $db->table_exists(self::TABEL_NAV);
    }

    public function nav_bersihkan($items)
    {
        $o = array(); $ada = array();
        foreach ((array) $items as $it) {
            if (count($o) >= 5) break;
            $k = is_array($it) ? trim((string) ($it['k'] ?? '')) : trim((string) $it);
            $lb = is_array($it) ? trim(strip_tags((string) ($it['label'] ?? ''))) : '';
            if ($k === '' || isset($ada[$k])) continue;
            if (strpos($k, 'act:') === 0) { if ( ! isset(self::$NAV_AKSI[substr($k, 4)])) continue; }
            elseif (strpos($k, 'link:') === 0) { $l = substr($k, 5); if ($l === '' || $l === '#' || strlen($l) > 120) continue; }
            else continue;
            $ada[$k] = 1;
            $o[] = array('k' => $k, 'label' => mb_substr($lb, 0, 16));
        }
        return $o;
    }

    /** susunan untuk level; $diatur diisi true bila level punya susunan sendiri */
    public function nav_level($idLevel, &$diatur = null)
    {
        $diatur = false;
        if ( ! $this->CI->db->table_exists(self::TABEL_NAV)) return self::nav_bawaan();
        $r = $this->CI->db->get_where(self::TABEL_NAV, array('id_level' => (int) $idLevel), 1)->row();
        if ( ! $r) return self::nav_bawaan();
        $d = $this->nav_bersihkan(json_decode((string) $r->data, true));
        if ( ! $d) return self::nav_bawaan();
        $diatur = true;
        return $d;
    }

    public function nav_simpan($idLevel, $items)
    {
        if ( ! $this->nav_tabel()) return false;
        $d = $this->nav_bersihkan($items);
        $db = $this->CI->db;
        $db->where('id_level', (int) $idLevel)->delete(self::TABEL_NAV);
        if ($d) $db->insert(self::TABEL_NAV, array('id_level' => (int) $idLevel, 'data' => json_encode($d), 'updated_at' => date('Y-m-d H:i:s')));
        return $d;
    }

    public function nav_hapus($idLevel)
    {
        if ($this->CI->db->table_exists(self::TABEL_NAV)) $this->CI->db->where('id_level', (int) $idLevel)->delete(self::TABEL_NAV);
    }

    /** atribut <html> untuk CSS */
    public static function atribut(array $p)
    {
        $p += self::$DEFAULT; // sesi lama belum punya pilihan baru
        $a = array('data-gaya' => $p['gaya'], 'data-tema' => $p['tema'], 'data-aksen' => $p['aksen'],
            // menu glassy hanya ada di gaya Sinar; pada gaya klasik dipakai menu gelap
            'data-sidebar' => $p['sidebar'] === 'glassy' && $p['gaya'] !== 'sinar' ? 'gelap' : $p['sidebar'], 'data-warna-menu' => $p['warna_menu'],
            'data-kepadatan' => $p['kepadatan'], 'data-huruf' => $p['huruf'], 'data-font' => $p['font'], 'data-tebal' => $p['tebal'], 'data-kartu' => $p['kartu'], 'data-animasi' => $p['animasi'],
            'data-nav-hp' => $p['nav_hp'], 'data-huruf-hp' => $p['huruf_hp'], 'data-kepadatan-hp' => $p['kepadatan_hp']);
        $s = '';
        foreach ($a as $k => $v) $s .= ' ' . $k . '="' . htmlspecialchars($v, ENT_QUOTES) . '"';
        return $s;
    }

    /** variabel CSS warna aksen */
    public static function css_aksen($kode)
    {
        $a = isset(self::$AKSEN[$kode]) ? self::$AKSEN[$kode] : self::$AKSEN['sx'];
        return ':root{--top-accent:' . $a[1] . ';--top-accent-600:' . $a[2] . ';--top-accent-50:' . $a[3] . ';--top-accent-rgb:' . $a[4] . ';}';
    }
}
