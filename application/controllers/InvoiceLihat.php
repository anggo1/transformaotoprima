<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * v28 - Lihat invoice & faktur pajak (baca-saja) untuk Gudang / Service / Marketing.
 * Hanya invoice yang sudah diproses Accounting (sudah ACC / terbit) yang tampil; draft tidak terlihat.
 * Dipakai lewat InvoiceGudang, InvoiceService, InvoiceMarketing (masing-masing menu & hak aksesnya sendiri).
 */
class InvoiceLihat extends MY_Controller
{
    /** sumber yang boleh dilihat: KPO, KU, WO, UNIT ; kosong = semua */
    protected $sumber = array();
    protected $judul = 'Invoice & Faktur Pajak';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('accounting/Mod_invoice', 'inv');
        $this->wajib('view');
    }

    private function ctrl() { return get_class($this); }

    public function index()
    {
        $f = array('dari' => tgl_sql($this->input->get('dari')) ?: date('Y-m-01', strtotime('-2 month')), 'sampai' => tgl_sql($this->input->get('sampai')) ?: date('Y-m-d'),
            'status' => (string) $this->input->get('status'), 'q' => trim((string) $this->input->get('q')), 'sumber' => $this->sumber, 'hanya_acc' => 1);
        if ($f['q'] !== '' && ! $this->input->get('dari')) $f['dari'] = '2000-01-01'; // cari nomor tanpa batas tanggal
        $this->template->load('layoutbackend', 'accounting/invoice/lihat', array('page' => $this->judul, 'judul' => $this->judul, 'f' => $f,
            'rows' => $this->inv->daftar($f), 'ctrl' => $this->ctrl(), 'boleh_cetak' => $this->boleh('print') || $this->boleh('view')));
    }

    private function cek($id)
    {
        $f = $this->db->get_where('tbl_acc_faktur', array('id' => (int) $id, 'jenis' => 'AR'))->row();
        if ( ! $f || $f->status === 'BATAL') show_404();
        if ($this->sumber && ! $this->db->where('id_faktur', $f->id)->where_in('sumber', $this->sumber)->count_all_results('tbl_acc_invoice_sumber')) show_error('Invoice ini bukan dari bagian Anda.', 403);
        return $f;
    }

    public function cetak($id = 0)
    {
        $this->cek($id);
        $this->load->view('accounting/invoice/cetak', array('f' => $this->inv->cetak((int) $id)));
    }

    public function berkas($id = 0, $jenis = 'TTD')
    {
        $this->cek($id);
        $p = $this->inv->berkas((int) $id, $jenis === 'FP' ? 'FP' : 'TTD');
        if ( ! $p) show_404();
        header('Content-Type: ' . (substr($p, -4) === '.pdf' ? 'application/pdf' : (substr($p, -4) === '.png' ? 'image/png' : 'image/jpeg')));
        header('Content-Length: ' . filesize($p));
        header('Content-Disposition: inline; filename="' . basename($p) . '"');
        readfile($p);
        exit;
    }
}
