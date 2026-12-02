<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Daftar pengguna: tambah / ubah / nonaktifkan / reset password / hapus,
 * wilayah akses per user dan hak akses khusus per user (menimpa hak level).
 */
class User extends MY_Controller
{
    const PASS_RESET = '12341234';

    public function __construct()
    {
        parent::__construct();
        $this->load->library('akses', null, 'aksesLib');
        $this->wajib('view');
    }

    private function super() { return (int) $this->session->userdata('id_level') === 1; }

    public function index()
    {
        $lv = $this->db->order_by('id_level')->get('tbl_userlevel')->result();
        if ( ! $this->super()) $lv = array_values(array_filter($lv, function ($l) { return (int) $l->id_level !== 1; }));
        $data = array('page' => 'Daftar Pengguna', 'judul' => 'Management User', 'akses' => $this->hak_akses(),
            'level' => $lv, 'kota' => $this->db->order_by('id_kota')->get('tbl_kota')->result(), 'cari' => (string) $this->input->get('cari'));
        $this->template->load('layoutbackend', 'admin/user_data', $data);
    }

    /** data user (JSON) */
    public function data()
    {
        $khusus = $this->aksesLib->jumlah_khusus();
        $kol = 'u.id_user, u.username, u.full_name, u.id_level, u.image, u.is_active, u.lokasi, l.nama_level, l.wilayah AS wilayah_level'
             . ($this->db->field_exists('wilayah_akses', 'tbl_user') ? ', u.wilayah_akses, u.terakhir_login' : '');
        $rows = $this->db->select($kol, false)->from('tbl_user u')->join('tbl_userlevel l', 'l.id_level = u.id_level', 'left')
            ->order_by('u.is_active', 'ASC')->order_by('u.full_name', 'ASC')->get()->result_array();
        $semua = $this->aksesLib->semua_wilayah();
        foreach ($rows as &$r) {
            $r['khusus'] = isset($khusus[$r['id_user']]) ? $khusus[$r['id_user']] : 0;
            $r['wilayah_efektif'] = $this->aksesLib->wilayah_user($r['id_user'], $r['id_level']);
            $r['wilayah_semua'] = count($r['wilayah_efektif']) === count($semua);
            $r['foto'] = $r['image'] && is_file(FCPATH . 'assets/foto/user/' . $r['image']) ? base_url('assets/foto/user/' . rawurlencode($r['image'])) : '';
            unset($r['image']);
        }
        $this->json(array('status' => true, 'data' => $rows, 'saya' => (int) $this->session->userdata('id_user')));
    }

    public function simpan()
    {
        $id = (int) $this->input->post('id_user');
        $this->wajib($id ? 'edit' : 'add');
        $username = trim((string) $this->input->post('username'));
        $nama = trim((string) $this->input->post('full_name'));
        $pass = (string) $this->input->post('password');
        $level = (int) $this->input->post('id_level');
        if ($username === '' || $nama === '' || ! $level) $this->json(array('status' => false, 'pesan' => 'Username, nama lengkap dan level wajib diisi.'));
        if ( ! preg_match('/^[A-Za-z0-9._-]{3,20}$/', $username)) $this->json(array('status' => false, 'pesan' => 'Username 3–20 karakter: huruf, angka, titik, garis bawah atau minus.'));
        if ( ! $id && strlen($pass) < 6) $this->json(array('status' => false, 'pesan' => 'Password minimal 6 karakter.'));
        if ($pass !== '' && strlen($pass) < 6) $this->json(array('status' => false, 'pesan' => 'Password minimal 6 karakter.'));
        if ($level === 1 && ! $this->super()) $this->json(array('status' => false, 'pesan' => 'Hanya Super Admin yang dapat memberi level Super Admin.'), 403);
        if ( ! $this->db->get_where('tbl_userlevel', array('id_level' => $level))->num_rows()) $this->json(array('status' => false, 'pesan' => 'Level tidak ditemukan.'));
        if ($this->db->where('LOWER(username)', strtolower($username))->where('id_user !=', $id)->count_all_results('tbl_user'))
            $this->json(array('status' => false, 'pesan' => 'Username sudah dipakai.'));
        if ($id) {
            $lama = $this->db->get_where('tbl_user', array('id_user' => $id))->row();
            if ( ! $lama) $this->json(array('status' => false, 'pesan' => 'User tidak ditemukan.'));
            if ((int) $lama->id_level === 1 && ! $this->super()) $this->json(array('status' => false, 'pesan' => 'User Super Admin hanya dapat diubah oleh Super Admin.'), 403);
        }
        $kota = $this->db->get_where('tbl_kota', array('id_kota' => (int) $this->input->post('id_kota')))->row();
        $wm = (string) $this->input->post('wilayah_mode');
        $wl = array_values(array_intersect($this->aksesLib->semua_wilayah(), (array) $this->input->post('wilayah')));
        $wa = $wm === 'semua' ? '*' : ($wm === 'pilih' ? implode(',', $wl) : '');
        if ($wm === 'pilih' && ! $wl) $this->json(array('status' => false, 'pesan' => 'Pilih minimal satu wilayah akses.'));
        if ($id === (int) $this->session->userdata('id_user') && $this->input->post('is_active') === 'N') $this->json(array('status' => false, 'pesan' => 'Anda tidak dapat menonaktifkan akun sendiri.'));

        $row = array('username' => $username, 'full_name' => mb_substr($nama, 0, 50), 'id_level' => $level,
            'is_active' => $this->input->post('is_active') === 'N' ? 'N' : 'Y',
            'lokasi' => $kota ? $kota->nama_kota : '', 'id_lokasi' => $kota ? (string) $kota->id_kota : '');
        if ($this->db->field_exists('wilayah_akses', 'tbl_user')) $row['wilayah_akses'] = $wa;
        if ($pass !== '') $row['password'] = get_hash($pass);

        if ( ! empty($_FILES['foto']['name'])) {
            $this->load->library('upload');
            $this->upload->initialize(array('upload_path' => './assets/foto/user/', 'allowed_types' => 'jpg|jpeg|png|gif|webp', 'max_size' => 1024,
                'file_name' => 'u' . ($id ?: 'baru') . '_' . substr(md5(uniqid('', true)), 0, 8), 'overwrite' => false));
            if ( ! $this->upload->do_upload('foto')) $this->json(array('status' => false, 'pesan' => strip_tags($this->upload->display_errors())));
            $row['image'] = $this->upload->data('file_name');
            if ($id && ! empty($lama->image) && is_file(FCPATH . 'assets/foto/user/' . $lama->image)) @unlink(FCPATH . 'assets/foto/user/' . $lama->image);
        }

        if ($id) $this->db->where('id_user', $id)->update('tbl_user', $row);
        else { $this->db->insert('tbl_user', $row); $id = (int) $this->db->insert_id(); }
        $this->aksesLib->reset_cache();
        $this->json(array('status' => true, 'id' => $id, 'pesan' => 'Data pengguna disimpan.'));
    }

    public function status()
    {
        $this->wajib('edit');
        $id = (int) $this->input->post('id');
        if ($id === (int) $this->session->userdata('id_user')) $this->json(array('status' => false, 'pesan' => 'Anda tidak dapat menonaktifkan akun sendiri.'));
        $u = $this->db->get_where('tbl_user', array('id_user' => $id))->row();
        if ( ! $u) $this->json(array('status' => false, 'pesan' => 'User tidak ditemukan.'));
        if ((int) $u->id_level === 1 && ! $this->super()) $this->json(array('status' => false, 'pesan' => 'Tidak diizinkan.'), 403);
        $baru = $u->is_active === 'Y' ? 'N' : 'Y';
        $this->db->where('id_user', $id)->update('tbl_user', array('is_active' => $baru));
        $this->json(array('status' => true, 'pesan' => $baru === 'Y' ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.'));
    }

    public function reset()
    {
        $this->wajib('edit');
        $id = (int) $this->input->post('id');
        $u = $this->db->get_where('tbl_user', array('id_user' => $id))->row();
        if ( ! $u) $this->json(array('status' => false, 'pesan' => 'User tidak ditemukan.'));
        if ((int) $u->id_level === 1 && ! $this->super()) $this->json(array('status' => false, 'pesan' => 'Tidak diizinkan.'), 403);
        $this->db->where('id_user', $id)->update('tbl_user', array('password' => get_hash(self::PASS_RESET)));
        $this->json(array('status' => true, 'pesan' => 'Password ' . $u->username . ' direset menjadi ' . self::PASS_RESET . '. Minta user segera menggantinya di Profil.'));
    }

    public function hapus()
    {
        $this->wajib('delete');
        $id = (int) $this->input->post('id');
        if ($id === (int) $this->session->userdata('id_user')) $this->json(array('status' => false, 'pesan' => 'Anda tidak dapat menghapus akun sendiri.'));
        $u = $this->db->get_where('tbl_user', array('id_user' => $id))->row();
        if ( ! $u) $this->json(array('status' => false, 'pesan' => 'User tidak ditemukan.'));
        if ((int) $u->id_level === 1 && ! $this->super()) $this->json(array('status' => false, 'pesan' => 'Tidak diizinkan.'), 403);
        if ($u->image && is_file(FCPATH . 'assets/foto/user/' . $u->image)) @unlink(FCPATH . 'assets/foto/user/' . $u->image);
        $this->db->delete('tbl_akses_user', array('id_user' => $id));
        $this->db->delete('tbl_user', array('id_user' => $id));
        $this->json(array('status' => true, 'pesan' => 'User dihapus.'));
    }

    /** matriks hak khusus user (JSON) */
    public function akses($id = 0)
    {
        $u = $this->db->select('u.id_user, u.username, u.full_name, u.id_level, l.nama_level')->from('tbl_user u')
            ->join('tbl_userlevel l', 'l.id_level = u.id_level', 'left')->where('u.id_user', (int) $id)->get()->row();
        if ( ! $u) $this->json(array('status' => false, 'pesan' => 'User tidak ditemukan.'), 404);
        $this->json(array('status' => true, 'user' => $u, 'menu' => $this->aksesLib->matriks((int) $u->id_level, (int) $u->id_user)));
    }

    public function simpan_akses()
    {
        $this->wajib('edit');
        $u = $this->db->get_where('tbl_user', array('id_user' => (int) $this->input->post('id_user')))->row();
        if ( ! $u) $this->json(array('status' => false, 'pesan' => 'User tidak ditemukan.'));
        if ((int) $u->id_level === 1) $this->json(array('status' => false, 'pesan' => 'Super Admin selalu memiliki akses penuh.'));
        if ($this->input->post('reset') === 'Y') { $this->db->delete('tbl_akses_user', array('id_user' => $u->id_user)); $n = 0; }
        else {
            $hak = json_decode((string) $this->input->post('hak'), true);
            $n = $this->aksesLib->simpan_user($u->id_user, $u->id_level, is_array($hak) ? $hak : array());
        }
        $this->aksesLib->reset_cache();
        $this->json(array('status' => $n !== false, 'pesan' => $n ? $n . ' submenu memakai hak khusus untuk ' . $u->username . '.' : 'Hak akses ' . $u->username . ' kembali mengikuti level.'));
    }
}
