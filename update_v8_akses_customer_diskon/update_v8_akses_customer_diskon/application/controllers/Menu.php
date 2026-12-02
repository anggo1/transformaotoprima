<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Struktur menu aplikasi: menu induk + submenu dalam satu halaman (pohon).
 * Menandai data bermasalah: submenu tanpa menu induk, link ganda, controller tidak ditemukan.
 */
class Menu extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('akses', null, 'aksesLib');
        $this->wajib('view');
    }

    public function index()
    {
        $data = array('page' => 'Struktur Menu', 'judul' => 'Management User', 'akses' => $this->hak_akses(),
            'level' => $this->db->order_by('id_level')->get('tbl_userlevel')->result());
        $this->template->load('layoutbackend', 'admin/menu_data', $data);
    }

    /** controller untuk link ada? ('#' / kosong dianggap ada) */
    private function link_ada($link)
    {
        $l = trim((string) $link, '/ ');
        if ($l === '' || $l === '#') return true;
        $seg = explode('/', $l); $c = $seg[0];
        if (is_file(APPPATH . 'controllers/' . ucfirst($c) . '.php') || is_file(APPPATH . 'controllers/' . $c . '.php')) return true;
        foreach (glob(APPPATH . 'controllers/*.php') as $f) if (strcasecmp(basename($f, '.php'), $c) === 0) return true;
        return false;
    }

    /** pohon menu (JSON) */
    public function data()
    {
        $menus = $this->db->order_by('urutan', 'ASC')->get('tbl_menu')->result_array();
        $subs = $this->db->order_by('urutan', 'ASC')->order_by('nama_submenu', 'ASC')->get('tbl_submenu')->result_array();
        $lvS = array(); foreach ($this->db->select('id_submenu, COUNT(*) n', false)->where('view_level', 'Y')->group_by('id_submenu')->get('tbl_akses_submenu')->result() as $r) $lvS[$r->id_submenu] = (int) $r->n;
        $lvM = array(); foreach ($this->db->select('id_menu, COUNT(*) n', false)->where('view_level', 'Y')->group_by('id_menu')->get('tbl_akses_menu')->result() as $r) $lvM[$r->id_menu] = (int) $r->n;
        $hit = array(); foreach (array_merge($menus, $subs) as $x) { $l = strtolower(trim((string) $x['link'], '/ ')); if ($l !== '' && $l !== '#') $hit[$l] = isset($hit[$l]) ? $hit[$l] + 1 : 1; }
        $ids = array();
        foreach ($menus as &$m) {
            $ids[$m['id_menu']] = true;
            $m['level'] = isset($lvM[$m['id_menu']]) ? $lvM[$m['id_menu']] : 0;
            $m['ada'] = $this->link_ada($m['link']);
            $m['ganda'] = ($l = strtolower(trim((string) $m['link'], '/ '))) !== '' && $l !== '#' && $hit[$l] > 1;
            $m['subs'] = array();
        }
        unset($m);
        $yatim = array();
        foreach ($subs as $s) {
            $s['level'] = isset($lvS[$s['id_submenu']]) ? $lvS[$s['id_submenu']] : 0;
            $s['ada'] = $this->link_ada($s['link']);
            $l = strtolower(trim((string) $s['link'], '/ '));
            $s['ganda'] = $l !== '' && $l !== '#' && $hit[$l] > 1;
            if (isset($ids[$s['id_menu']])) { foreach ($menus as &$m) if ($m['id_menu'] == $s['id_menu']) { $m['subs'][] = $s; break; } unset($m); }
            else $yatim[] = $s;
        }
        $this->json(array('status' => true, 'menu' => $menus, 'yatim' => $yatim));
    }

    private function bersih_icon($i)
    {
        $i = trim(preg_replace('/[^a-z0-9 \-]/i', '', (string) $i));
        return $i === '' ? 'far fa-circle' : mb_substr($i, 0, 50);
    }

    public function simpan_menu()
    {
        $id = (int) $this->input->post('id_menu');
        $this->wajib($id ? 'edit' : 'add');
        $nama = trim((string) $this->input->post('nama'));
        if ($nama === '') $this->json(array('status' => false, 'pesan' => 'Nama menu wajib diisi.'));
        $link = trim((string) $this->input->post('link')) ?: '#';
        $row = array('nama_menu' => mb_substr($nama, 0, 50), 'link' => mb_substr($link, 0, 100), 'icon' => $this->bersih_icon($this->input->post('icon')),
            'is_active' => $this->input->post('is_active') === 'N' ? 'N' : 'Y');
        if ($id) $this->db->where('id_menu', $id)->update('tbl_menu', $row);
        else {
            $row['urutan'] = (int) $this->db->select_max('urutan')->get('tbl_menu')->row()->urutan + 1;
            $this->db->insert('tbl_menu', $row); $id = (int) $this->db->insert_id();
            $this->beri_level_menu($id);
        }
        $this->aksesLib->reset_cache();
        $this->json(array('status' => true, 'id' => $id, 'pesan' => 'Menu disimpan.'));
    }

    /** baris akses menu untuk semua level (Super Admin langsung boleh lihat) */
    private function beri_level_menu($id_menu)
    {
        foreach ($this->db->select('id_level')->get('tbl_userlevel')->result() as $l)
            if ( ! $this->db->get_where('tbl_akses_menu', array('id_level' => $l->id_level, 'id_menu' => $id_menu))->num_rows())
                $this->db->insert('tbl_akses_menu', array('id_level' => $l->id_level, 'id_menu' => $id_menu, 'view_level' => (int) $l->id_level === 1 ? 'Y' : 'N'));
    }

    public function simpan_submenu()
    {
        $id = (int) $this->input->post('id_submenu');
        $this->wajib($id ? 'edit' : 'add');
        $nama = trim((string) $this->input->post('nama'));
        $link = trim((string) $this->input->post('link'));
        $menu = (int) $this->input->post('id_menu');
        if ($nama === '' || $link === '') $this->json(array('status' => false, 'pesan' => 'Nama dan link submenu wajib diisi.'));
        if ( ! $this->db->get_where('tbl_menu', array('id_menu' => $menu))->num_rows()) $this->json(array('status' => false, 'pesan' => 'Pilih menu induk.'));
        $row = array('nama_submenu' => mb_substr($nama, 0, 50), 'link' => mb_substr($link, 0, 100), 'icon' => $this->bersih_icon($this->input->post('icon')),
            'id_menu' => $menu, 'is_active' => $this->input->post('is_active') === 'N' ? 'N' : 'Y');
        if ($id) {
            $lama = $this->db->get_where('tbl_submenu', array('id_submenu' => $id))->row();
            if ($lama && (int) $lama->id_menu !== $menu) $row['urutan'] = (int) $this->db->select_max('urutan')->where('id_menu', $menu)->get('tbl_submenu')->row()->urutan + 1;
            $this->db->where('id_submenu', $id)->update('tbl_submenu', $row);
        } else {
            $row['urutan'] = (int) $this->db->select_max('urutan')->where('id_menu', $menu)->get('tbl_submenu')->row()->urutan + 1;
            $this->db->insert('tbl_submenu', $row); $id = (int) $this->db->insert_id();
        }
        // level yang diberi hak (lihat atau penuh) dari form
        $beri = (array) $this->input->post('level');
        $hak = (string) $this->input->post('hak') === 'penuh' ? 'Y' : 'N';
        foreach ($this->db->select('id_level')->get('tbl_userlevel')->result() as $l) {
            $ada = $this->db->get_where('tbl_akses_submenu', array('id_level' => $l->id_level, 'id_submenu' => $id))->row();
            $pilih = (int) $l->id_level === 1 || in_array((string) $l->id_level, $beri, true);
            if ($ada && ! $pilih) continue; // hak yang sudah ada tidak dicabut dari sini (atur di Level & Hak Akses)
            $set = array('view_level' => $pilih ? 'Y' : 'N');
            foreach (array('add', 'edit', 'delete', 'print', 'upload') as $k) $set[$k . '_level'] = $pilih && ((int) $l->id_level === 1 || $hak === 'Y') ? 'Y' : ($ada ? $ada->{$k . '_level'} : 'N');
            if ($ada) $this->db->where('id', $ada->id)->update('tbl_akses_submenu', $set);
            else $this->db->insert('tbl_akses_submenu', $set + array('id_level' => $l->id_level, 'id_submenu' => $id));
            if ($pilih) {
                $m = $this->db->get_where('tbl_akses_menu', array('id_level' => $l->id_level, 'id_menu' => $menu))->row();
                if ($m) $this->db->where('id', $m->id)->update('tbl_akses_menu', array('view_level' => 'Y'));
                else $this->db->insert('tbl_akses_menu', array('id_level' => $l->id_level, 'id_menu' => $menu, 'view_level' => 'Y'));
            }
        }
        $this->aksesLib->reset_cache();
        $this->json(array('status' => true, 'id' => $id, 'pesan' => 'Submenu disimpan.'));
    }

    /** level yang punya hak lihat submenu (untuk form) */
    public function level_submenu($id = 0)
    {
        $o = array(); foreach ($this->db->select('id_level')->get_where('tbl_akses_submenu', array('id_submenu' => (int) $id, 'view_level' => 'Y'))->result() as $r) $o[] = (string) $r->id_level;
        $this->json(array('status' => true, 'level' => $o));
    }

    /** aktif / nonaktif */
    public function status()
    {
        $this->wajib('edit');
        $jenis = $this->input->post('jenis') === 'menu' ? 'menu' : 'submenu';
        $id = (int) $this->input->post('id');
        $t = 'tbl_' . $jenis; $k = 'id_' . $jenis;
        $r = $this->db->get_where($t, array($k => $id))->row();
        if ( ! $r) $this->json(array('status' => false, 'pesan' => 'Data tidak ditemukan.'));
        $this->db->where($k, $id)->update($t, array('is_active' => $r->is_active === 'N' ? 'Y' : 'N'));
        $this->aksesLib->reset_cache();
        $this->json(array('status' => true));
    }

    /** simpan urutan: urut = [id, id, ...] untuk satu jenis (menu / submenu dalam satu menu induk) */
    public function urut()
    {
        $this->wajib('edit');
        $jenis = $this->input->post('jenis') === 'menu' ? 'menu' : 'submenu';
        $ids = array_map('intval', (array) $this->input->post('urut'));
        foreach ($ids as $i => $id) $this->db->where('id_' . $jenis, $id)->update('tbl_' . $jenis, array('urutan' => $i + 1));
        $this->aksesLib->reset_cache();
        $this->json(array('status' => true));
    }

    public function hapus()
    {
        $this->wajib('delete');
        $jenis = $this->input->post('jenis') === 'menu' ? 'menu' : 'submenu';
        $id = (int) $this->input->post('id');
        if ($jenis === 'menu') {
            $n = $this->db->where('id_menu', $id)->count_all_results('tbl_submenu');
            if ($n) $this->json(array('status' => false, 'pesan' => 'Menu masih memiliki ' . $n . ' submenu. Pindahkan atau hapus submenunya terlebih dahulu.'));
            $this->db->delete('tbl_akses_menu', array('id_menu' => $id));
            $this->db->delete('tbl_menu', array('id_menu' => $id));
        } else {
            $this->db->delete('tbl_akses_submenu', array('id_submenu' => $id));
            if ($this->db->table_exists('tbl_akses_user')) $this->db->delete('tbl_akses_user', array('id_submenu' => $id));
            $this->db->delete('tbl_submenu', array('id_submenu' => $id));
        }
        $this->aksesLib->reset_cache();
        $this->json(array('status' => true, 'pesan' => ucfirst($jenis) . ' dihapus.'));
    }

    /** bersihkan data yatim: hak akses tanpa menu/submenu */
    public function rapikan()
    {
        $this->wajib('edit');
        $this->db->query('DELETE a FROM tbl_akses_submenu a LEFT JOIN tbl_submenu s ON s.id_submenu = a.id_submenu WHERE s.id_submenu IS NULL');
        $n = $this->db->affected_rows();
        $this->db->query('DELETE a FROM tbl_akses_menu a LEFT JOIN tbl_menu m ON m.id_menu = a.id_menu WHERE m.id_menu IS NULL');
        $n += $this->db->affected_rows();
        if ($this->db->table_exists('tbl_akses_user')) { $this->db->query('DELETE a FROM tbl_akses_user a LEFT JOIN tbl_submenu s ON s.id_submenu = a.id_submenu WHERE s.id_submenu IS NULL'); $n += $this->db->affected_rows(); }
        $this->aksesLib->reset_cache();
        $this->json(array('status' => true, 'pesan' => $n . ' baris hak akses yatim dibersihkan.'));
    }
}
