<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Hak akses TOP ERP.
 *  - Hak per level   : tbl_akses_menu / tbl_akses_submenu (seperti sebelumnya)
 *  - Hak khusus user : tbl_akses_user, menimpa hak level untuk submenu tertentu
 *  - Wilayah         : tbl_userlevel.wilayah ('' = semua) dan tbl_user.wilayah_akses ('' = ikut level, '*' = semua)
 * Super Admin (level 1) selalu punya akses penuh ke semua wilayah.
 */
class Akses
{
    public static $HAK = array('view' => 'Lihat', 'add' => 'Tambah', 'edit' => 'Ubah', 'delete' => 'Hapus', 'print' => 'Cetak', 'upload' => 'Impor');

    protected $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->pastikan_skema();
    }

    private function db() { return $this->CI->db; }

    public function pastikan_skema()
    {
        $s = $this->CI->session;
        if ($s && $s->userdata('skema_akses_v8') === 'ok') return;
        $db = $this->db();
        if ( ! $db->table_exists('tbl_akses_user') || ! $db->field_exists('wilayah', 'tbl_userlevel') || ! $db->field_exists('wilayah_akses', 'tbl_user')) {
            $d = $db->db_debug; $db->db_debug = false;
            foreach (array(array('tbl_userlevel', 'keterangan', "varchar(150) NOT NULL DEFAULT ''"), array('tbl_userlevel', 'wilayah', "varchar(150) NOT NULL DEFAULT ''"),
                array('tbl_user', 'wilayah_akses', "varchar(150) NOT NULL DEFAULT ''"), array('tbl_user', 'terakhir_login', "datetime NULL DEFAULT NULL")) as $k)
                if ( ! $db->field_exists($k[1], $k[0])) $db->query('ALTER TABLE `' . $k[0] . '` ADD COLUMN `' . $k[1] . '` ' . $k[2]);
            $db->query("CREATE TABLE IF NOT EXISTS tbl_akses_user (id int NOT NULL AUTO_INCREMENT, id_user int NOT NULL, id_submenu int NOT NULL,
                view_level enum('Y','N') NOT NULL DEFAULT 'N', add_level enum('Y','N') NOT NULL DEFAULT 'N', edit_level enum('Y','N') NOT NULL DEFAULT 'N',
                delete_level enum('Y','N') NOT NULL DEFAULT 'N', print_level enum('Y','N') NOT NULL DEFAULT 'N', upload_level enum('Y','N') NOT NULL DEFAULT 'N',
                PRIMARY KEY (id), UNIQUE KEY uk_akses_user (id_user, id_submenu)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            $db->db_debug = $d; $db->data_cache = array();
        }
        if ($s && $db->table_exists('tbl_akses_user')) $s->set_userdata('skema_akses_v8', 'ok');
    }

    /* ======================= wilayah ======================= */
    public function semua_wilayah()
    {
        $o = array();
        foreach ($this->db()->order_by('id_kota')->get('tbl_kota')->result() as $k) $o[] = $k->nama_kota;
        return $o;
    }

    private static function daftar($s)
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $s)), 'strlen'));
    }

    /** wilayah yang boleh dikelola user (nama_kota) */
    public function wilayah_user($id_user, $id_level)
    {
        $semua = $this->semua_wilayah();
        if ((int) $id_level === 1) return $semua;
        $u = $this->db()->select('wilayah_akses')->get_where('tbl_user', array('id_user' => (int) $id_user))->row();
        $w = $u ? trim((string) $u->wilayah_akses) : '';
        if ($w === '*') return $semua;
        if ($w === '') {
            $l = $this->db()->select('wilayah')->get_where('tbl_userlevel', array('id_level' => (int) $id_level))->row();
            $w = $l ? trim((string) $l->wilayah) : '';
            if ($w === '') return $semua;
        }
        return array_values(array_intersect($semua, self::daftar($w)));
    }

    /* ======================= hak per submenu ======================= */
    /** hak efektif satu link untuk user (null = tidak ada baris; pemanggil memutuskan default) */
    public function hak_link($link, $id_user, $id_level)
    {
        $db = $this->db();
        $sub = $db->select('id_submenu')->get_where('tbl_submenu', array('link' => $link), 1)->row();
        if ( ! $sub) return null;
        $u = $db->get_where('tbl_akses_user', array('id_user' => (int) $id_user, 'id_submenu' => $sub->id_submenu), 1)->row();
        if ($u) return $u;
        return $db->get_where('tbl_akses_submenu', array('id_level' => (int) $id_level, 'id_submenu' => $sub->id_submenu), 1)->row();
    }

    /**
     * Matriks hak: menu -> submenu -> hak level (+ hak khusus user bila $id_user).
     * Submenu nonaktif / tanpa menu induk tidak ditampilkan.
     */
    public function matriks($id_level, $id_user = 0)
    {
        $db = $this->db();
        $menus = $db->order_by('urutan', 'ASC')->get('tbl_menu')->result_array();
        $subs = $db->select('s.*')->from('tbl_submenu s')->join('tbl_menu m', 'm.id_menu = s.id_menu')
            ->order_by('s.urutan', 'ASC')->order_by('s.nama_submenu', 'ASC')->get()->result_array();
        $lv = array(); foreach ($db->get_where('tbl_akses_submenu', array('id_level' => (int) $id_level))->result_array() as $r) $lv[$r['id_submenu']] = $r;
        $lm = array(); foreach ($db->get_where('tbl_akses_menu', array('id_level' => (int) $id_level))->result_array() as $r) $lm[$r['id_menu']] = $r['view_level'];
        $us = array();
        if ($id_user) foreach ($db->get_where('tbl_akses_user', array('id_user' => (int) $id_user))->result_array() as $r) $us[$r['id_submenu']] = $r;
        $out = array();
        foreach ($menus as $m) { $m['view'] = isset($lm[$m['id_menu']]) ? $lm[$m['id_menu']] : 'N'; $m['subs'] = array(); $out[$m['id_menu']] = $m; }
        foreach ($subs as $s) {
            $h = array(); $k = array();
            foreach (self::$HAK as $x => $n) {
                $h[$x] = isset($lv[$s['id_submenu']]) ? $lv[$s['id_submenu']][$x . '_level'] : 'N';
                $k[$x] = isset($us[$s['id_submenu']]) ? $us[$s['id_submenu']][$x . '_level'] : null;
            }
            $s['level'] = $h; $s['user'] = isset($us[$s['id_submenu']]) ? $k : null;
            $out[$s['id_menu']]['subs'][] = $s;
        }
        return array_values($out);
    }

    /** simpan hak level. $hak = array(id_submenu => array('view'=>'Y',...)); menu tampil bila ada submenu yang boleh dilihat */
    public function simpan_level($id_level, array $hak, array $menuTanpaSub = array())
    {
        $db = $this->db(); $id_level = (int) $id_level;
        $db->trans_start();
        $ada = array(); foreach ($db->select('id, id_submenu')->get_where('tbl_akses_submenu', array('id_level' => $id_level))->result() as $r) $ada[$r->id_submenu] = $r->id;
        // hanya submenu yang tampil di matriks (punya menu induk); hak submenu yatim tidak disentuh
        $semua = $db->select('s.id_submenu, s.id_menu')->from('tbl_submenu s')->join('tbl_menu m', 'm.id_menu = s.id_menu')->get()->result();
        $lihatMenu = array();
        foreach ($semua as $s) {
            $row = array(); foreach (self::$HAK as $x => $n) $row[$x . '_level'] = ! empty($hak[$s->id_submenu][$x]) ? 'Y' : 'N';
            if ($row['view_level'] === 'Y') $lihatMenu[$s->id_menu] = true;
            if (isset($ada[$s->id_submenu])) $db->where('id', $ada[$s->id_submenu])->update('tbl_akses_submenu', $row);
            else $db->insert('tbl_akses_submenu', $row + array('id_level' => $id_level, 'id_submenu' => $s->id_submenu));
        }
        foreach ($menuTanpaSub as $id_menu => $v) if ($v) $lihatMenu[(int) $id_menu] = true;
        $this->simpan_menu_level($id_level, $lihatMenu);
        $db->trans_complete();
        return $db->trans_status();
    }

    private function simpan_menu_level($id_level, array $lihat)
    {
        $db = $this->db();
        $ada = array(); foreach ($db->select('id, id_menu')->get_where('tbl_akses_menu', array('id_level' => $id_level))->result() as $r) $ada[$r->id_menu] = $r->id;
        foreach ($db->select('id_menu')->get('tbl_menu')->result() as $m) {
            $v = ! empty($lihat[$m->id_menu]) ? 'Y' : 'N';
            if (isset($ada[$m->id_menu])) $db->where('id', $ada[$m->id_menu])->update('tbl_akses_menu', array('view_level' => $v));
            else $db->insert('tbl_akses_menu', array('id_level' => $id_level, 'id_menu' => $m->id_menu, 'view_level' => $v));
        }
    }

    /** salin seluruh hak level sumber ke level tujuan */
    public function salin_level($dari, $ke)
    {
        $m = $this->matriks($dari);
        $hak = array(); $tanpa = array();
        foreach ($m as $menu) {
            if ( ! $menu['subs']) $tanpa[$menu['id_menu']] = $menu['view'] === 'Y';
            foreach ($menu['subs'] as $s) foreach ($s['level'] as $x => $v) if ($v === 'Y') $hak[$s['id_submenu']][$x] = 1;
        }
        return $this->simpan_level($ke, $hak, $tanpa);
    }

    /**
     * simpan hak khusus user. $hak sama dengan simpan_level; hanya submenu yang BERBEDA dari hak level yang disimpan,
     * sehingga perubahan hak level tetap berlaku untuk submenu lain.
     */
    public function simpan_user($id_user, $id_level, array $hak)
    {
        $db = $this->db(); $id_user = (int) $id_user;
        $lv = array(); foreach ($db->get_where('tbl_akses_submenu', array('id_level' => (int) $id_level))->result_array() as $r) $lv[$r['id_submenu']] = $r;
        $db->trans_start();
        $db->delete('tbl_akses_user', array('id_user' => $id_user));
        $n = 0;
        foreach ($db->select('s.id_submenu')->from('tbl_submenu s')->join('tbl_menu m', 'm.id_menu = s.id_menu')->get()->result() as $s) {
            $row = array(); $beda = false;
            foreach (self::$HAK as $x => $nm) {
                $row[$x . '_level'] = ! empty($hak[$s->id_submenu][$x]) ? 'Y' : 'N';
                $asal = isset($lv[$s->id_submenu]) ? $lv[$s->id_submenu][$x . '_level'] : 'N';
                if ($row[$x . '_level'] !== $asal) $beda = true;
            }
            if ($beda) { $db->insert('tbl_akses_user', $row + array('id_user' => $id_user, 'id_submenu' => $s->id_submenu)); $n++; }
        }
        $db->trans_complete();
        return $db->trans_status() ? $n : false;
    }

    public function jumlah_khusus()
    {
        $o = array();
        foreach ($this->db()->select('id_user, COUNT(*) n', false)->group_by('id_user')->get('tbl_akses_user')->result() as $r) $o[$r->id_user] = (int) $r->n;
        return $o;
    }

    /** menu sidebar untuk user: hak level digabung hak khusus user */
    public function menu_user($id_user, $id_level)
    {
        $db = $this->db();
        $subs = $db->select('b.id_submenu, b.id_menu, b.nama_submenu, b.icon, b.link, IFNULL(u.view_level, a.view_level) AS v', false)
            ->from('tbl_submenu b')
            ->join('tbl_akses_submenu a', 'a.id_submenu = b.id_submenu AND a.id_level = ' . (int) $id_level, 'left')
            ->join('tbl_akses_user u', 'u.id_submenu = b.id_submenu AND u.id_user = ' . (int) $id_user, 'left')
            ->group_start()->where('b.is_active', 'Y')->or_where('b.is_active IS NULL', null, false)->group_end()
            ->having('v', 'Y')->order_by('b.urutan', 'ASC')->get()->result_array();
        $byMenu = array(); foreach ($subs as $s) { unset($s['v']); $byMenu[$s['id_menu']][] = $s; }
        $lihat = array(); foreach ($db->get_where('tbl_akses_menu', array('id_level' => (int) $id_level, 'view_level' => 'Y'))->result() as $r) $lihat[$r->id_menu] = true;
        $mains = $db->select('id_menu, nama_menu, icon, link')->group_start()->where('is_active', 'Y')->or_where('is_active IS NULL', null, false)->group_end()
            ->order_by('urutan', 'ASC')->get('tbl_menu')->result_array();
        $out = array();
        foreach ($mains as $m) {
            $punya = isset($byMenu[$m['id_menu']]);
            $tunggal = $m['link'] !== '#' && $m['link'] !== '';
            // menu induk tampil bila punya submenu yang boleh dilihat, atau menu tunggal (tanpa submenu) yang dibuka untuk level
            if ( ! $punya && ! ($tunggal && isset($lihat[$m['id_menu']]))) continue;
            $m['subs'] = $punya ? $byMenu[$m['id_menu']] : array();
            $out[] = $m;
        }
        return $out;
    }

    /** hapus cache menu di sesi (dipanggil setelah hak / menu berubah) */
    public function reset_cache()
    {
        $this->CI->session->unset_userdata(array('menu_cache', 'menu_cache_level', 'menu_cache_time', 'wilayah_cache'));
    }
}
