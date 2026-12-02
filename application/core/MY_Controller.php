<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base controller untuk semua halaman yang membutuhkan login.
 * - Kompatibel PHP 7.4 s/d 8.4
 * - Menyediakan helper hak akses (view/add/edit/delete/print) berbasis tbl_akses_submenu
 */
class MY_Controller extends CI_Controller
{
    /** @var object|null baris hak akses submenu untuk halaman aktif */
    protected $akses = null;

    /** @var int level output buffer milik controller (lihat Template::load) */
    public $top_ob_level = 0;

    public function __construct()
    {
        parent::__construct();

        // MySQL 8 (server Ubuntu) memakai sql_mode ketat secara default. Kode lama memakai
        // GROUP BY gaya MySQL 5 (error 1055) dan tanggal '0000-00-00' (error 1525), jadi
        // koneksi aplikasi memakai mode yang kompatibel. Setelan server tidak diubah.
        if (isset($this->db) && $this->db->conn_id) {
            $this->db->query("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
        }

        // Tampung output yang di-echo controller sebelum layout (mis. show_my_modal)
        // agar dicetak di dalam <body>, bukan sebelum <!DOCTYPE> (mencegah quirks mode)
        ob_start();
        $this->top_ob_level = ob_get_level();

        if ($this->session->userdata('username') == '') {
            if ($this->input->is_ajax_request()) {
                // AJAX: kirim 401 agar layout dapat mengarahkan ke halaman login
                $this->output->set_status_header(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('status' => FALSE, 'error' => TRUE, 'session_expired' => TRUE,
                    'pesan' => 'Sesi Anda telah berakhir, silakan login kembali.'));
                exit;
            }
            redirect('login/logout');
        }

        // preferensi tampilan & bahasa (dimuat sekali per sesi)
        $this->load->library('preferensi');
        $this->load->helper('bahasa');
        $pref = $this->session->userdata('pref');
        // default tampilan dari Administrator dicek setiap permintaan (1 query ringan berdasarkan kunci utama):
        // bila Administrator mengubah default, pilihan sesi semua pengguna langsung dimuat ulang
        $v = $this->preferensi->versi_default();
        if (is_array($pref) && $v !== (string) $this->session->userdata('pref_versi')) $pref = null;
        if ( ! is_array($pref) || ! isset($pref['gaya'])) {
            $pref = $this->preferensi->get((int) $this->session->userdata('id_user'));
            $this->session->set_userdata(array('pref' => $pref, 'pref_versi' => $v, 'pref_paksa' => $this->preferensi->versi_paksa()));
            $this->session->unset_userdata(array('menu_cache', 'menu_cache_level', 'menu_cache_time'));
        }
        $this->lang->load('top', $pref['bahasa'] === 'en' ? 'english' : 'indonesian');

        // riwayat pengguna: halaman yang dibuka & setiap perubahan data (ditulis saat permintaan selesai)
        try {
            $this->load->library('riwayat');
            $this->riwayat->catat_permintaan();
        } catch (\Throwable $e) {
            log_message('error', 'Riwayat: ' . $e->getMessage());
        }
    }

    /**
     * Ambil hak akses submenu untuk link (default: segment pertama URL).
     */
    protected function hak_akses($link = null)
    {
        $default = ($link === null);
        if ($default && $this->akses !== null) {
            return $this->akses;
        }
        $link    = $link ?: (string) $this->uri->segment(1);
        $idlevel = (int) $this->session->userdata('id_level');

        $row = null;
        $sub = $this->db->select('id_submenu')->get_where('tbl_submenu', array('link' => $link), 1)->row();
        if ($sub) {
            // hak khusus user (menimpa hak level), lalu hak level
            if ($this->db->table_exists('tbl_akses_user'))
                $row = $this->db->get_where('tbl_akses_user', array('id_user' => (int) $this->session->userdata('id_user'), 'id_submenu' => $sub->id_submenu), 1)->row();
            if ( ! $row) $row = $this->db->get_where('tbl_akses_submenu', array('id_level' => $idlevel, 'id_submenu' => $sub->id_submenu), 1)->row();
        }

        if ( ! $row) {
            // Super Admin (level 1) selalu punya akses penuh
            $full = ($idlevel === 1) ? 'Y' : 'N';
            $row = (object) array('view_level' => $full, 'add_level' => $full, 'edit_level' => $full,
                'delete_level' => $full, 'print_level' => $full, 'upload_level' => $full);
        }
        if ($default) {
            $this->akses = $row;
        }
        return $row;
    }

    /** daftar wilayah (nama_kota) yang boleh dikelola user ini; di-cache di sesi 10 menit */
    protected function wilayah_akses()
    {
        $c = $this->session->userdata('wilayah_cache');
        if (is_array($c) && isset($c['t']) && time() - $c['t'] < 600) return $c['w'];
        $this->load->library('akses', null, 'aksesLib');
        $w = $this->aksesLib->wilayah_user((int) $this->session->userdata('id_user'), (int) $this->session->userdata('id_level'));
        $this->session->set_userdata('wilayah_cache', array('t' => time(), 'w' => $w));
        return $w;
    }

    /** true bila user boleh mengelola semua wilayah (berhak memilih "Semua wilayah") */
    protected function wilayah_semua()
    {
        $this->load->library('akses', null, 'aksesLib');
        return count(array_diff($this->aksesLib->semua_wilayah(), $this->wilayah_akses())) === 0;
    }

    /**
     * Validasi pilihan wilayah dari form: '' = semua wilayah (hanya bila user berhak semua wilayah).
     * Menghentikan request (403 JSON) bila tidak berhak.
     */
    protected function wajib_wilayah($w)
    {
        $w = trim((string) $w);
        if ($w === '' ? $this->wilayah_semua() : in_array($w, $this->wilayah_akses(), true)) return $w;
        $this->json(array('status' => FALSE, 'error' => TRUE, 'pesan' => 'Anda tidak berhak mengelola data wilayah ' . ($w === '' ? 'Semua wilayah' : $w) . '.'), 403);
    }

    /** true bila user punya hak tertentu: view|add|edit|delete|print|upload */
    protected function boleh($hak = 'view')
    {
        $a = $this->hak_akses();
        $k = $hak . '_level';
        return isset($a->$k) && $a->$k === 'Y';
    }

    /** hentikan request bila tidak punya hak */
    protected function wajib($hak = 'view')
    {
        if ($this->boleh($hak)) {
            return;
        }
        if ($this->input->is_ajax_request() || $this->input->method() === 'post') {
            $this->json(array('status' => FALSE, 'error' => TRUE,
                'pesan' => 'Anda tidak memiliki hak akses (' . $hak . ') untuk menu ini.'), 403);
            exit;
        }
        show_error('Anda tidak memiliki hak akses ke halaman ini.', 403, 'Akses Ditolak');
    }

    /** kirim respon JSON dan selesai */
    protected function json($data, $status = 200)
    {
        $this->output->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data))
            ->_display();
        exit;
    }
}
