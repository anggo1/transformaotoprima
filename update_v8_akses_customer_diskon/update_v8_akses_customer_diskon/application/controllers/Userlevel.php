<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Level pengguna & hak akses.
 * Satu halaman: daftar level (kiri) + matriks hak per menu/submenu (kanan):
 * Lihat / Tambah / Ubah / Hapus / Cetak / Impor, ditambah wilayah yang boleh dikelola level.
 */
class Userlevel extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('akses', null, 'aksesLib');
        $this->wajib('view');
    }

    public function index()
    {
        $data = array('page' => 'Level & Hak Akses', 'judul' => 'Management User', 'akses' => $this->hak_akses(),
            'wilayah' => $this->aksesLib->semua_wilayah(), 'hak' => Akses::$HAK);
        $this->template->load('layoutbackend', 'admin/user_level', $data);
    }

    /** daftar level + jumlah user (JSON) */
    public function daftar()
    {
        $jml = array();
        foreach ($this->db->select('id_level, COUNT(*) n, SUM(is_active = \'Y\') a', false)->group_by('id_level')->get('tbl_user')->result() as $r) $jml[$r->id_level] = $r;
        $hak = array();
        foreach ($this->db->select('id_level, SUM(view_level = \'Y\') v', false)->group_by('id_level')->get('tbl_akses_submenu')->result() as $r) $hak[$r->id_level] = (int) $r->v;
        $out = array();
        foreach ($this->db->order_by('id_level')->get('tbl_userlevel')->result() as $l) {
            $out[] = array('id' => (int) $l->id_level, 'nama' => (string) $l->nama_level, 'ket' => (string) ($l->keterangan ?? ''),
                'wilayah' => (string) ($l->wilayah ?? ''), 'user' => isset($jml[$l->id_level]) ? (int) $jml[$l->id_level]->n : 0,
                'aktif' => isset($jml[$l->id_level]) ? (int) $jml[$l->id_level]->a : 0, 'menu' => isset($hak[$l->id_level]) ? $hak[$l->id_level] : 0);
        }
        $this->json(array('status' => true, 'data' => $out, 'total_submenu' => $this->db->count_all('tbl_submenu')));
    }

    /** matriks hak satu level (JSON) */
    public function matriks($id = 0)
    {
        $l = $this->db->get_where('tbl_userlevel', array('id_level' => (int) $id))->row();
        if ( ! $l) $this->json(array('status' => false, 'pesan' => 'Level tidak ditemukan.'), 404);
        $users = $this->db->select('id_user, username, full_name, is_active')->order_by('full_name')->get_where('tbl_user', array('id_level' => (int) $id))->result();
        $this->json(array('status' => true, 'level' => $l, 'menu' => $this->aksesLib->matriks((int) $id), 'users' => $users));
    }

    /** tambah / ubah level (nama, keterangan, wilayah) */
    public function simpan()
    {
        $id = (int) $this->input->post('id_level');
        $this->wajib($id ? 'edit' : 'add');
        $nama = trim((string) $this->input->post('nama_level'));
        if ($nama === '') $this->json(array('status' => false, 'pesan' => 'Nama level wajib diisi.'));
        $dup = $this->db->where('LOWER(nama_level)', strtolower($nama))->where('id_level !=', $id)->count_all_results('tbl_userlevel');
        if ($dup) $this->json(array('status' => false, 'pesan' => 'Nama level sudah dipakai.'));
        $w = array_values(array_intersect($this->aksesLib->semua_wilayah(), (array) $this->input->post('wilayah')));
        $semua = $this->input->post('wilayah_semua') === 'Y' || count($w) === count($this->aksesLib->semua_wilayah());
        $row = array('nama_level' => mb_substr($nama, 0, 50), 'keterangan' => mb_substr((string) $this->input->post('keterangan'), 0, 150),
            'wilayah' => $semua ? '' : implode(',', $w));
        if ( ! $semua && ! $w) $this->json(array('status' => false, 'pesan' => 'Pilih minimal satu wilayah, atau Semua wilayah.'));
        if ($id) {
            $this->db->where('id_level', $id)->update('tbl_userlevel', $row);
        } else {
            $this->db->insert('tbl_userlevel', $row);
            $id = (int) $this->db->insert_id();
            $dari = (int) $this->input->post('salin_dari');
            if ($dari) $this->aksesLib->salin_level($dari, $id);
            else $this->aksesLib->simpan_level($id, array());
        }
        $this->aksesLib->reset_cache();
        $this->json(array('status' => true, 'id' => $id, 'pesan' => 'Level disimpan.'));
    }

    /** simpan matriks hak level */
    public function simpan_hak()
    {
        $this->wajib('edit');
        $id = (int) $this->input->post('id_level');
        if ($id === 1) $this->json(array('status' => false, 'pesan' => 'Super Admin selalu memiliki akses penuh.'));
        if ( ! $this->db->get_where('tbl_userlevel', array('id_level' => $id))->num_rows()) $this->json(array('status' => false, 'pesan' => 'Level tidak ditemukan.'));
        $hak = json_decode((string) $this->input->post('hak'), true);
        $menu = json_decode((string) $this->input->post('menu'), true);
        $ok = $this->aksesLib->simpan_level($id, is_array($hak) ? $hak : array(), is_array($menu) ? $menu : array());
        $this->aksesLib->reset_cache();
        $this->json(array('status' => (bool) $ok, 'pesan' => $ok ? 'Hak akses level disimpan. User level ini melihat perubahan menu paling lambat 10 menit (atau setelah login ulang).' : 'Gagal menyimpan hak akses.'));
    }

    /** salin hak dari level lain ke level ini */
    public function salin()
    {
        $this->wajib('edit');
        $ke = (int) $this->input->post('id_level'); $dari = (int) $this->input->post('dari');
        if ($ke === 1 || ! $dari || $dari === $ke) $this->json(array('status' => false, 'pesan' => 'Pilihan level tidak valid.'));
        $ok = $this->aksesLib->salin_level($dari, $ke);
        $this->aksesLib->reset_cache();
        $this->json(array('status' => (bool) $ok, 'pesan' => 'Hak akses disalin.'));
    }

    public function hapus()
    {
        $this->wajib('delete');
        $id = (int) $this->input->post('id_level');
        if ($id === 1) $this->json(array('status' => false, 'pesan' => 'Level Super Admin tidak dapat dihapus.'));
        $n = $this->db->where('id_level', $id)->count_all_results('tbl_user');
        if ($n) $this->json(array('status' => false, 'pesan' => 'Level masih dipakai ' . $n . ' user. Pindahkan user ke level lain terlebih dahulu.'));
        $this->db->trans_start();
        $this->db->delete('tbl_akses_submenu', array('id_level' => $id));
        $this->db->delete('tbl_akses_menu', array('id_level' => $id));
        $this->db->delete('tbl_userlevel', array('id_level' => $id));
        $this->db->trans_complete();
        $this->json(array('status' => true, 'pesan' => 'Level dihapus.'));
    }
}
