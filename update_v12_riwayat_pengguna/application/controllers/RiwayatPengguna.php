<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Riwayat Pengguna: siapa membuka / mengubah apa, kapan, dari perangkat mana, berhasil atau gagal.
 * Data dicatat otomatis oleh library Riwayat; halaman ini untuk melihat, mengekspor dan membersihkan.
 */
class RiwayatPengguna extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('riwayat');
        if ( ! $this->admin()) $this->wajib('view');
        if ( ! $this->riwayat->siap()) show_error('Tabel riwayat belum dapat dibuat. Jalankan file database/migrasi_v12_riwayat_pengguna.sql.', 500, 'Migrasi diperlukan');
    }

    private function admin() { return in_array((int) $this->session->userdata('id_level'), array(1, 12), true); }
    /** pengaturan & pembersihan: Super Admin / Admin System atau yang punya hak hapus di menu ini */
    private function pengelola() { return $this->admin() || $this->boleh('delete'); }

    public function index()
    {
        $users = $this->db->select('u.id_user, u.full_name, u.username, l.nama_level')->from('tbl_user u')
            ->join('tbl_userlevel l', 'l.id_level = u.id_level', 'left')->order_by('u.full_name')->get()->result();
        list($nFile, $bFile) = $this->riwayat->info_log_error();
        $st = $this->db->query('SELECT COUNT(*) n, MIN(waktu) awal FROM ' . Riwayat::TABEL)->row();
        $data = array(
            'page' => 'Riwayat Pengguna', 'judul' => 'Sistem', 'users' => $users, 'kategori' => Riwayat::$KATEGORI,
            'levels' => $this->db->order_by('id_level')->get('tbl_userlevel')->result(),
            'modul' => $this->db->query('SELECT modul, MAX(nama_menu) nama FROM ' . Riwayat::TABEL . ' WHERE waktu >= ? GROUP BY modul ORDER BY nama', array(date('Y-m-d', strtotime('-90 days'))))->result(),
            'set' => $this->riwayat->setting(), 'masa' => Riwayat::$MASA, 'pengelola' => $this->pengelola(),
            'total' => (int) $st->n, 'awal' => $st->awal, 'log_file' => $nFile, 'log_byte' => $bFile,
        );
        $this->template->load('layoutbackend', 'riwayat/index', $data);
    }

    /** terapkan filter ke query builder */
    private function filter($src)
    {
        $db = $this->db;
        $dari = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $src('dari')) ? $src('dari') : date('Y-m-d', strtotime('-6 days'));
        $sampai = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $src('sampai')) ? $src('sampai') : date('Y-m-d');
        $db->where('waktu >=', $dari . ' 00:00:00')->where('waktu <=', $sampai . ' 23:59:59');
        if ((int) $src('id_user') > 0) $db->where('id_user', (int) $src('id_user'));
        if ((int) $src('id_level') > 0) $db->where('id_level', (int) $src('id_level'));
        $k = (string) $src('kategori');
        if ($k === 'perubahan') $db->where_in('kategori', array('tambah', 'ubah', 'hapus', 'batal', 'approval', 'impor', 'proses'));
        elseif ($k === 'akses') $db->where_in('kategori', array('login', 'logout', 'login_gagal'));
        elseif (isset(Riwayat::$KATEGORI[$k])) $db->where('kategori', $k);
        if (in_array($src('status'), array('berhasil', 'gagal'), true)) $db->where('status', $src('status'));
        if ((string) $src('modul') !== '') $db->where('modul', (string) $src('modul'));
        $q = trim((string) $src('q'));
        if ($q !== '') {
            $db->group_start()->like('keterangan', $q)->or_like('ref', $q)->or_like('nama', $q)->or_like('username', $q)->or_like('url', $q)->or_like('ip', $q)->or_like('pesan', $q);
            if (mb_strlen($q) >= 3) $db->or_like('data', $q);
            $db->group_end();
        }
        return array($dari, $sampai);
    }

    public function ajax_list()
    {
        $p = function ($k) { return $this->input->post($k); };
        $start = max(0, (int) $p('start')); $len = (int) $p('length'); $len = $len < 1 || $len > 500 ? 25 : $len;
        $this->filter($p);
        $total = $this->db->count_all_results(Riwayat::TABEL, false);
        $rows = $this->db->select('id, waktu, id_user, username, nama, nama_level, lokasi, kategori, modul, nama_menu, aksi, keterangan, ref, metode, status, pesan, durasi_ms, ip, perangkat')
            ->order_by('waktu', 'DESC')->order_by('id', 'DESC')->limit($len, $start)->get()->result();
        $this->json(array('draw' => (int) $p('draw'), 'recordsTotal' => $total, 'recordsFiltered' => $total, 'data' => $rows));
    }

    public function ringkasan()
    {
        $g = function ($k) { return $this->input->get($k); };
        $this->filter($g);
        $r = $this->db->select("COUNT(*) total, COUNT(DISTINCT NULLIF(id_user,0)) pengguna,
            SUM(kategori IN ('tambah','ubah','hapus','batal','approval','impor','proses')) perubahan,
            SUM(kategori IN ('hapus','batal')) hapus, SUM(status = 'gagal') gagal, SUM(kategori = 'login_gagal') login_gagal", false)
            ->get(Riwayat::TABEL)->row_array();
        $this->filter($g);
        $top = $this->db->select('nama, username, COUNT(*) n')->where('id_user >', 0)->group_by('id_user, nama, username')->order_by('n', 'DESC')->limit(5)->get(Riwayat::TABEL)->result();
        $this->filter($g);
        $menu = $this->db->select("IF(nama_menu = '', modul, nama_menu) nama, COUNT(*) n", false)->where_not_in('kategori', array('login', 'logout', 'login_gagal', 'sistem'))
            ->group_by('nama')->order_by('n', 'DESC')->limit(5)->get(Riwayat::TABEL)->result();
        $this->json(array('status' => true, 'r' => array_map('intval', $r), 'top' => $top, 'menu' => $menu));
    }

    public function detail($id = 0)
    {
        $r = $this->db->get_where(Riwayat::TABEL, array('id' => (int) $id), 1)->row_array();
        if ( ! $r) $this->json(array('status' => false, 'pesan' => 'Riwayat tidak ditemukan (mungkin sudah dibersihkan).'));
        $r['data'] = $r['data'] !== null && $r['data'] !== '' ? json_decode($r['data'], true) : null;
        $this->json(array('status' => true, 'r' => $r));
    }

    /** unduh CSV sesuai filter (maks. 100.000 baris) */
    public function ekspor()
    {
        $g = function ($k) { return $this->input->get($k); };
        list($dari, $sampai) = $this->filter($g);
        $q = $this->db->select('waktu, nama, username, nama_level, lokasi, kategori, nama_menu, modul, aksi, keterangan, ref, metode, url, status, pesan, durasi_ms, ip, perangkat, data')
            ->order_by('waktu', 'DESC')->order_by('id', 'DESC')->limit(100000)->get(Riwayat::TABEL);
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="riwayat_pengguna_' . $dari . '_sd_' . $sampai . '.csv"');
        $f = fopen('php://output', 'w');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, array('Waktu', 'Nama', 'Username', 'Level', 'Cabang', 'Jenis', 'Menu', 'Modul', 'Aksi', 'Keterangan', 'Referensi', 'Metode', 'URL', 'Status', 'Pesan', 'Durasi (ms)', 'IP', 'Perangkat', 'Data'), ';');
        while ($r = $q->unbuffered_row('array')) {
            $r['kategori'] = isset(Riwayat::$KATEGORI[$r['kategori']]) ? Riwayat::$KATEGORI[$r['kategori']][0] : $r['kategori'];
            fputcsv($f, array_values($r), ';');
        }
        fclose($f);
        exit;
    }

    public function simpan_setting()
    {
        if ( ! $this->pengelola()) $this->json(array('status' => false, 'pesan' => 'Hanya Administrator yang dapat mengubah pengaturan riwayat.'), 403);
        $masa = (int) $this->input->post('simpan_hari'); $err = (int) $this->input->post('log_error_hari');
        if ( ! isset(Riwayat::$MASA[$masa])) $this->json(array('status' => false, 'pesan' => 'Masa simpan tidak valid.'));
        if ( ! in_array($err, array(7, 14, 30, 60, 90), true)) $err = 30;
        $this->riwayat->simpan_setting(array('simpan_hari' => $masa, 'log_error_hari' => $err, 'catat_halaman' => $this->input->post('catat_halaman') === 'Y' ? 'Y' : 'N'));
        $this->json(array('status' => true, 'pesan' => 'Pengaturan riwayat disimpan. Riwayat lebih lama dari ' . Riwayat::$MASA[$masa] . ' dibersihkan otomatis setiap hari.'));
    }

    /** bersihkan manual: "otomatis" = jalankan aturan masa simpan sekarang; "rentang" = hapus periode tertentu */
    public function bersihkan()
    {
        if ( ! $this->pengelola()) $this->json(array('status' => false, 'pesan' => 'Hanya Administrator yang dapat membersihkan riwayat.'), 403);
        $mode = (string) $this->input->post('mode');
        if ($mode === 'otomatis') {
            $h = $this->riwayat->bersih_otomatis(true);
            $this->json(array('status' => true, 'pesan' => 'Selesai: ' . number_format($h[0], 0, ',', '.') . ' riwayat dan ' . $h[1] . ' file log error dihapus.'));
        }
        $dari = (string) $this->input->post('dari'); $sampai = (string) $this->input->post('sampai');
        if ( ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) || $dari > $sampai)
            $this->json(array('status' => false, 'pesan' => 'Periode tidak valid.'));
        // riwayat 7 hari terakhir tidak boleh dihapus manual (jejak pembersihan & aktivitas terbaru tetap ada)
        $aman = date('Y-m-d', strtotime('-7 days'));
        if ($sampai >= $aman) $this->json(array('status' => false, 'pesan' => 'Riwayat 7 hari terakhir tidak dapat dihapus. Pilih periode sampai paling lambat ' . date('d-m-Y', strtotime($aman . ' -1 day')) . '.'));
        $n = $this->riwayat->hapus_sebelum(date('Y-m-d', strtotime($sampai . ' +1 day')) . ' 00:00:00', $dari . ' 00:00:00');
        $this->riwayat->catat('sistem', 'Pembersihan manual riwayat periode ' . date('d-m-Y', strtotime($dari)) . ' s/d ' . date('d-m-Y', strtotime($sampai)) . ': ' . number_format($n, 0, ',', '.') . ' baris dihapus',
            array('aksi' => 'bersihkan', 'data' => array('dari' => $dari, 'sampai' => $sampai, 'baris_dihapus' => $n)));
        $this->json(array('status' => true, 'pesan' => number_format($n, 0, ',', '.') . ' riwayat periode tersebut dihapus.'));
    }
}
