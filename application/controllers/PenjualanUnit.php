<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Penjualan Unit (Marketing Sales): satu baris per SPK / unit + riwayat pembayaran.
 * Data ini menjadi sumber Laporan Penjualan Sales bulanan dan posting ke akuntansi.
 */
class PenjualanUnit extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('marketing_model/Mod_penjualan_unit', 'pj');
        $this->wajib('view');
    }

    private function user() { return (string) $this->session->userdata('full_name'); }

    public function index()
    {
        $this->load->library('akuntansi');
        // v28: SPK baru yang belum tercatat otomatis dibuatkan data penjualan unit
        if (is_file(APPPATH . 'models/accounting/Mod_invoice.php')) { $this->load->model('accounting/Mod_invoice', 'inv'); $this->inv->sinkron_spk_baru(); }
        $kas = array();
        foreach ($this->akuntansi->akun_kategori('KAS_BANK') as $a) $kas[$a->kode_akun] = $a->kode_akun . ' · ' . $a->nama_akun;
        $data = array('page' => 'Penjualan Unit', 'judul' => 'Marketing Sales', 'akses' => $this->hak_akses(),
            'wilayah' => $this->wilayah_akses(), 'wil_semua' => $this->wilayah_semua(), 'wil_user' => (string) $this->session->userdata('lokasi'),
            'sales' => $this->pj->sales_list(), 'kas' => $kas, 'set' => $this->pj->setting(), 'BAYAR' => Mod_penjualan_unit::$BAYAR,
            'leasing' => array_column($this->db->distinct()->select('leasing')->where('leasing !=', '')->order_by('leasing')->get('tbl_mk_penjualan')->result_array(), 'leasing'),
            'ppn_default' => (float) $this->akuntansi->setting('ppn_persen', '11') ?: 11);
        $this->template->load('layoutbackend', 'marketing/penjualan_unit', $data);
    }

    /** daftar (JSON) */
    public function data()
    {
        $bulan = (string) $this->input->get('bulan');
        $f = array('wilayah' => $this->filter_wilayah(), 'sales' => (string) $this->input->get('sales'), 'cari' => trim((string) $this->input->get('cari')),
            'status_bayar' => (string) $this->input->get('status'));
        if (preg_match('/^\d{4}-\d{2}$/', $bulan)) { $f['dari'] = $bulan . '-01'; $f['sampai'] = date('Y-m-t', strtotime($f['dari'])); }
        if ($this->input->get('piutang') === 'Y') { unset($f['dari']); $f['aktif'] = 1; }
        $rows = $this->pj->daftar($f);
        if ($this->input->get('piutang') === 'Y') $rows = array_values(array_filter($rows, function ($r) { return $r->sisa > 0.5; }));
        $out = array();
        foreach ($rows as $r) $out[] = array('id' => (int) $r->id, 'no_spk' => $r->no_spk, 'tgl_spk' => $r->tgl_spk, 'konsumen' => $r->nama_konsumen, 'tipe' => $r->tipe_kendaraan,
            'rangka' => $r->no_rangka, 'sales' => $r->nama_sales, 'wilayah' => $r->wilayah, 'cara' => $r->cara_bayar, 'leasing' => $r->leasing, 'netto' => $r->netto, 'tagihan' => $r->tagihan,
            'diterima' => $r->diterima, 'sisa' => $r->sisa, 'status' => $r->status, 'status_bayar' => $r->status_bayar, 'telat' => $r->telat, 'posting' => (bool) $r->id_faktur,
            'est_lunas' => $r->tgl_est_lunas);
        $this->json(array('status' => true, 'data' => $out));
    }

    /** wilayah filter: '' = semua wilayah yang boleh dilihat user */
    private function filter_wilayah()
    {
        $w = (string) $this->input->get('wilayah');
        $boleh = $this->wilayah_akses();
        return $w !== '' && in_array($w, $boleh, true) ? array($w) : ($this->wilayah_semua() ? null : $boleh);
    }

    public function detail($id = 0)
    {
        $r = $this->pj->get($id);
        if ( ! $r) $this->json(array('status' => false, 'pesan' => 'Data tidak ditemukan.'), 404);
        if ( ! $this->wilayah_semua() && ! in_array($r->wilayah, $this->wilayah_akses(), true)) $this->json(array('status' => false, 'pesan' => 'Data wilayah lain.'), 403);
        $f = $r->id_faktur ? $this->db->select('no_faktur, no_ref_jurnal, status, terbayar')->get_where('tbl_acc_faktur', array('id' => $r->id_faktur))->row() : null;
        $this->json(array('status' => true, 'data' => $r, 'faktur' => $f, 'jenis_bayar' => Mod_penjualan_unit::$BAYAR));
    }

    public function simpan()
    {
        $id = (int) $this->input->post('id');
        $this->wajib($id ? 'edit' : 'add');
        if ($id) { $l = $this->db->select('wilayah')->get_where('tbl_mk_penjualan', array('id' => $id))->row(); if ($l) $this->wajib_wilayah($l->wilayah ?: ''); }
        $p = $this->input->post();
        $p['wilayah'] = (string) ($p['wilayah'] ?? '');
        if ($p['wilayah'] === '' || ! in_array($p['wilayah'], $this->wilayah_akses(), true))
            $this->json(array('status' => false, 'pesan' => 'Pilih cabang / wilayah penjualan yang boleh Anda kelola.'));
        $r = $this->pj->simpan($p, $this->user());
        if ( ! $r) $this->json(array('status' => false, 'pesan' => $this->pj->error));
        $this->json(array('status' => true, 'id' => $r, 'pesan' => 'Penjualan disimpan.'));
    }

    private function cek_wilayah_id($id)
    {
        $l = $this->db->select('wilayah')->get_where('tbl_mk_penjualan', array('id' => (int) $id))->row();
        if ( ! $l) $this->json(array('status' => false, 'pesan' => 'Data tidak ditemukan.'));
        $this->wajib_wilayah($l->wilayah ?: '');
    }

    public function batal()
    {
        $this->wajib('delete');
        $id = (int) $this->input->post('id'); $this->cek_wilayah_id($id);
        $ok = $this->input->post('hapus') === 'Y' ? $this->pj->hapus($id) : $this->pj->batal($id, (string) $this->input->post('alasan'));
        $this->json($ok ? array('status' => true, 'pesan' => $this->input->post('hapus') === 'Y' ? 'Data dihapus.' : 'SPK dibatalkan.') : array('status' => false, 'pesan' => $this->pj->error));
    }

    public function bayar_simpan()
    {
        if ( ! $this->boleh('add') && ! $this->boleh('edit')) $this->wajib('add');
        $this->cek_wilayah_id($this->input->post('id_penjualan'));
        $id = $this->pj->bayar_simpan($this->input->post(), $this->user());
        $this->json($id ? array('status' => true, 'pesan' => 'Pembayaran dicatat.') : array('status' => false, 'pesan' => $this->pj->error));
    }

    public function bayar_hapus()
    {
        $this->wajib('delete');
        $b = $this->db->get_where('tbl_mk_penjualan_bayar', array('id' => (int) $this->input->post('id')))->row();
        if ($b) $this->cek_wilayah_id($b->id_penjualan);
        $ok = $this->pj->bayar_hapus((int) $this->input->post('id'));
        $this->json($ok ? array('status' => true, 'pesan' => 'Pembayaran dihapus.') : array('status' => false, 'pesan' => $this->pj->error));
    }

    /** posting / batal posting satu penjualan ke akuntansi */
    public function posting()
    {
        $this->wajib('edit');
        $id = (int) $this->input->post('id'); $this->cek_wilayah_id($id);
        // v28: semua invoice harus di-ACC Finance. Selain Finance, posting = ajukan invoice ke menu Invoice & Penagihan.
        if (is_file(APPPATH . 'models/accounting/Mod_invoice.php')) {
            $this->load->model('accounting/Mod_invoice', 'inv');
            if ($this->input->post('batal') === 'Y' && ! $this->inv->boleh_acc()) $this->json(array('status' => false, 'pesan' => 'Batal posting invoice hanya oleh Finance.'));
            if ($this->input->post('batal') !== 'Y') {
                $idd = $this->inv->draft_unit($id, 'ajukan');
                if ( ! $idd) $this->json(array('status' => false, 'pesan' => $this->inv->error));
                if ( ! $this->inv->boleh_acc()) $this->json(array('status' => true, 'pesan' => 'Invoice unit diajukan ke Finance untuk ACC (menu Accounting > Invoice & Penagihan).'));
                $idf = $this->inv->draft_acc($idd);
                $this->json($idf ? array('status' => true, 'pesan' => 'Di-ACC & diposting: faktur piutang, PPN, titipan BBN, fee & penerimaan sudah dijurnal.') : array('status' => false, 'pesan' => $this->inv->error));
            }
        }
        $ok = $this->input->post('batal') === 'Y' ? $this->pj->batal_posting($id) : $this->pj->posting($id);
        $this->json($ok ? array('status' => true, 'pesan' => $this->input->post('batal') === 'Y' ? 'Posting dibatalkan, jurnal dihapus.' : 'Diposting: faktur piutang, PPN, titipan BBN, fee & penerimaan sudah dijurnal.')
                        : array('status' => false, 'pesan' => $this->pj->error));
    }

    /** referensi isian otomatis (JSON): stok chasis, customer, SPK */
    public function referensi()
    {
        $q = trim((string) $this->input->get('q'));
        $jenis = (string) $this->input->get('jenis');
        $o = array();
        if ($jenis === 'chasis' && $this->db->table_exists('tbl_mk_chasis')) {
            $this->db->select('chasis_id, type_body, no_rangka, no_mesin, sales, nama_customer, thn_produksi, status_chasis, tgl_masuk')->from('tbl_mk_chasis');
            if ($q !== '') $this->db->group_start()->like('no_rangka', $q)->or_like('no_mesin', $q)->or_like('nama_customer', $q)->or_like('type_body', $q)->group_end();
            foreach ($this->db->order_by('chasis_id', 'DESC')->limit(30)->get()->result() as $r)
                $o[] = array('id' => $r->chasis_id, 'text' => $r->no_rangka . ' · ' . $r->type_body . ($r->nama_customer ? ' · ' . $r->nama_customer : ''), 'd' => $r);
        } elseif ($jenis === 'customer') {
            $this->db->select('kode_cus, nama_cus, kota')->from('tbl_customer');
            if ($q !== '') $this->db->group_start()->like('nama_cus', $q)->or_like('kode_cus', $q)->group_end();
            foreach ($this->db->order_by('nama_cus')->limit(30)->get()->result() as $r) $o[] = array('id' => $r->kode_cus, 'text' => $r->nama_cus . ' (' . $r->kode_cus . ($r->kota ? ', ' . $r->kota : '') . ')', 'd' => $r);
        } elseif ($jenis === 'spk' && $this->db->table_exists('tbl_mk_spk')) {
            $this->db->select('id_spk, no_spk, tgl_spk, nama_pemesan, npwp_pemesan, type_kendaraan, warna, thn_produksi, harga_retail')->from('tbl_mk_spk');
            if ($q !== '') $this->db->group_start()->like('no_spk', $q)->or_like('nama_pemesan', $q)->group_end();
            foreach ($this->db->order_by('id_spk', 'DESC')->limit(30)->get()->result() as $r) $o[] = array('id' => $r->id_spk, 'text' => $r->no_spk . ' · ' . $r->nama_pemesan, 'd' => $r);
        }
        $this->json(array('results' => $o));
    }
}
