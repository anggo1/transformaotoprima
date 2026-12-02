<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Master Customer (After Sales) — satu-satunya sumber data customer untuk After Sales, Gudang & Marketing.
 */
class Customer extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Mod_customer');
        $this->Mod_customer->siapkan();
        // pencarian customer dipakai form modul lain (Gudang / Marketing): cukup sudah login
        if ($this->router->fetch_method() !== 'cari' && ! $this->admin()) $this->wajib('view');
    }

    private function admin() { return in_array((int) $this->session->userdata('id_level'), array(1, 12), true); }
    private function hak($h) { return $this->admin() || $this->boleh($h); }
    private function gagal($pesan, $kode = 200) { $this->json(array('status' => false, 'pesan' => $pesan), $kode); }

    public function index()
    {
        $data = array('page' => 'Data Customer', 'judul' => 'Customer',
            'kelompok' => $this->Mod_customer->kelompok(), 'ringkas' => $this->Mod_customer->ringkasan_kelompok(),
            'ref' => $this->Mod_customer->ref(), 'total' => $this->db->count_all('tbl_customer'),
            'hak' => array('add' => $this->hak('add'), 'edit' => $this->hak('edit'), 'delete' => $this->hak('delete'), 'kelola' => $this->hak('edit') && $this->hak('delete')),
            'belum' => count($this->Mod_customer->belum_terhubung()));
        $this->template->load('layoutbackend', 'service/customer', $data);
    }

    public function ajax_list()
    {
        $p = $this->input->post();
        $start = max(0, (int) ($p['start'] ?? 0)); $len = (int) ($p['length'] ?? 25); if ($len < 1 || $len > 500) $len = 25;
        list($total, $rows) = $this->Mod_customer->daftar(array('kelompok' => (string) ($p['kelompok'] ?? ''), 'q' => (string) ($p['q'] ?? '')), $start, $len, (string) ($p['urut'] ?? 'nama'));
        $this->json(array('draw' => (int) ($p['draw'] ?? 0), 'recordsTotal' => $total, 'recordsFiltered' => $total, 'data' => $rows));
    }

    public function detail($kode = '')
    {
        $c = $this->Mod_customer->get(urldecode($kode));
        if ( ! $c) $this->gagal('Customer tidak ditemukan.');
        $this->json(array('status' => true, 'c' => $c, 'trx' => $this->Mod_customer->transaksi($c->kode_cus)));
    }

    public function simpan()
    {
        $id = (int) $this->input->post('id_cus');
        if ( ! $this->hak($id ? 'edit' : 'add')) $this->gagal('Anda tidak memiliki hak ' . ($id ? 'mengubah' : 'menambah') . ' customer.', 403);
        $k = $this->Mod_customer->simpan($this->input->post());
        if ($k === false) $this->gagal($this->Mod_customer->error);
        $this->json(array('status' => true, 'pesan' => ($id ? 'Customer diperbarui' : 'Customer baru ditambahkan') . ' (' . $k . ').', 'kode' => $k));
    }

    public function hapus()
    {
        if ( ! $this->hak('delete')) $this->gagal('Anda tidak memiliki hak menghapus customer.', 403);
        $c = $this->Mod_customer->hapus((int) $this->input->post('id'));
        if ($c === false) $this->gagal($this->Mod_customer->error);
        $this->json(array('status' => true, 'pesan' => 'Customer ' . $c->nama_cus . ' dihapus.'));
    }

    public function gabung()
    {
        if ( ! $this->hak('edit') || ! $this->hak('delete')) $this->gagal('Menggabungkan customer butuh hak ubah & hapus.', 403);
        $r = $this->Mod_customer->gabung((string) $this->input->post('dari'), (string) $this->input->post('ke'));
        if ($r === false) $this->gagal($this->Mod_customer->error);
        $n = array_sum($r['pindah']);
        $this->json(array('status' => true, 'pesan' => $r['dari']->nama_cus . ' (' . $r['dari']->kode_cus . ') digabung ke ' . $r['ke']->nama_cus . ' (' . $r['ke']->kode_cus . '). ' . $n . ' baris transaksi dipindahkan.'));
    }

    public function duplikat()
    {
        $this->json(array('status' => true, 'data' => $this->Mod_customer->duplikat()));
    }

    public function belum_terhubung()
    {
        $this->json(array('status' => true, 'data' => $this->Mod_customer->belum_terhubung()));
    }

    public function hubungkan()
    {
        if ( ! $this->hak('edit')) $this->gagal('Anda tidak memiliki hak mengubah customer.', 403);
        $r = $this->Mod_customer->hubungkan((string) $this->input->post('nama'), (string) $this->input->post('aksi'), (string) $this->input->post('kode'), (string) $this->input->post('kelompok'));
        if ($r === false) $this->gagal($this->Mod_customer->error);
        $this->json(array('status' => true, 'pesan' => $r['n'] . ' unit ' . ($r['customer'] ? 'dihubungkan ke ' . $r['customer']->nama_cus . ' (' . $r['customer']->kode_cus . ')' : 'ditandai bukan customer') . '.'));
    }

    /** select2: ?q= */
    public function cari()
    {
        $o = array();
        foreach ($this->Mod_customer->cari($this->input->get('q'), 30) as $r)
            $o[] = array('id' => $r->kode_cus, 'text' => $r->nama_cus . ' (' . $r->kode_cus . ')' . ($r->kota ? ' · ' . $r->kota : ''), 'nama' => $r->nama_cus, 'kelompok' => $r->kelompok);
        $this->json(array('results' => $o));
    }

    public function kelompok_simpan()
    {
        if ( ! $this->hak('edit')) $this->gagal('Anda tidak memiliki hak mengubah kelompok.', 403);
        if ( ! $this->Mod_customer->kelompok_simpan((int) $this->input->post('id'), (string) $this->input->post('nama'))) $this->gagal($this->Mod_customer->error);
        $this->json(array('status' => true, 'pesan' => 'Kelompok disimpan.'));
    }

    public function kelompok_hapus()
    {
        if ( ! $this->hak('delete')) $this->gagal('Anda tidak memiliki hak menghapus kelompok.', 403);
        if ( ! $this->Mod_customer->kelompok_hapus((int) $this->input->post('id'))) $this->gagal($this->Mod_customer->error);
        $this->json(array('status' => true, 'pesan' => 'Kelompok dihapus.'));
    }

    /** ubah kelompok banyak customer sekaligus */
    public function atur_kelompok()
    {
        if ( ! $this->hak('edit')) $this->gagal('Anda tidak memiliki hak mengubah customer.', 403);
        $n = $this->Mod_customer->atur_kelompok((array) $this->input->post('kode'), (string) $this->input->post('kelompok'));
        $this->json(array('status' => true, 'pesan' => $n . ' customer dipindahkan ke kelompok ' . $this->input->post('kelompok') . '.'));
    }

    /** unduh Excel daftar customer + jumlah transaksi per modul */
    public function ekspor()
    {
        list(, $rows) = $this->Mod_customer->daftar(array('kelompok' => (string) $this->input->get('kelompok'), 'q' => (string) $this->input->get('q')), 0, 100000);
        $ref = $this->Mod_customer->ref();
        $head = array('Kode', 'Nama', 'Singkatan', 'Kelompok', 'Bidang usaha', 'Alamat', 'Kota', 'Telp', 'Fax', 'Contact person');
        foreach ($ref as $r) $head[] = $r['label'];
        $out = array($head);
        foreach ($rows as $c) {
            $b = array($c->kode_cus, $c->nama_cus, $c->kode_nama, $c->kelompok, $c->detail, $c->alamat, $c->kota, $c->no_tlp, $c->no_fax, $c->tlp_person);
            foreach ($ref as $k => $r) $b[] = isset($c->transaksi[$k]) ? $c->transaksi[$k] : 0;
            $out[] = $b;
        }
        $this->load->library('xlsx');
        $bin = $this->xlsx->tulis($out, 'Customer', array_merge(array(10, 40, 14, 24, 24, 40, 18, 15, 15, 18), array_fill(0, count($ref), 14)));
        if ($bin === false) show_error($this->xlsx->error);
        $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="Data_Customer_' . date('Ymd') . '.xlsx"')->set_output($bin);
    }
}
