<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Paket Service / Free Service Program (FSP): daftar jasa (kode XENTRY) + part tetap per paket.
 * Dipakai sebagai shortcut di Estimasi Penawaran Service (tombol "Paket FSP"); harga diambil saat paket dipakai
 * (tarif XENTRY sesuai jenis bayar WO & price list part), sehingga selalu mengikuti harga terbaru.
 */
class PaketService extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('diskon');
    }

    public function index()
    {
        $rows = $this->db->select('p.*, SUM(i.jenis = "S") AS n_jasa, SUM(i.jenis = "P") AS n_part', false)->from('tbl_af_paket p')
            ->join('tbl_af_paket_item i', 'i.id_paket = p.id', 'left')->group_by('p.id')->order_by('p.aktif', 'DESC')->order_by('p.kode')->get()->result();
        $this->template->load('layoutbackend', 'service/paket_service', array('page' => 'Paket Service (FSP)', 'judul' => 'After Sales', 'rows' => $rows, 'akses' => $this->hak_akses()));
    }

    public function get($id = 0)
    {
        $p = $this->db->get_where('tbl_af_paket', array('id' => (int) $id))->row();
        if ( ! $p) $this->json(array('status' => false, 'pesan' => 'Paket tidak ditemukan'));
        $p->items = $this->db->order_by('urut')->order_by('id')->get_where('tbl_af_paket_item', array('id_paket' => $p->id))->result();
        $this->json(array('status' => true, 'data' => $p));
    }

    /** cari jasa (XENTRY) / part untuk ditambahkan ke paket */
    public function cari()
    {
        $q = trim((string) $this->input->get('q')); $j = $this->input->get('jenis') === 'P' ? 'P' : 'S';
        $o = array();
        if (strlen($q) >= 2) {
            if ($j === 'S') {
                foreach ($this->db->select('code, description, duration')->group_start()->like('code', $q)->or_like('description', $q)->group_end()->limit(20)->get('tbl_after_sales_operation_time')->result() as $r)
                    $o[] = array('kode' => $r->code, 'nama' => $r->description, 'qty' => (float) str_replace(',', '.', $r->duration) ?: 1);
            } else {
                foreach ($this->db->select('no_part, nama_part')->group_start()->like('no_part', $q)->or_like('nama_part', $q)->group_end()->limit(20)->get('tbl_wh_barang')->result() as $r)
                    $o[] = array('kode' => $r->no_part, 'nama' => $r->nama_part, 'qty' => 1);
            }
        }
        $this->json(array('status' => true, 'data' => $o));
    }

    public function simpan()
    {
        $id = (int) $this->input->post('id');
        $this->wajib($id ? 'edit' : 'add');
        $kode = strtoupper(trim((string) $this->input->post('kode'))); $nama = trim((string) $this->input->post('nama'));
        $items = json_decode((string) $this->input->post('items'), true);
        $err = array();
        if ($kode === '' || strlen($kode) > 20) $err[] = 'Kode paket wajib (maks. 20 karakter).';
        if ($nama === '') $err[] = 'Nama paket wajib.';
        if ( ! is_array($items) || ! $items) $err[] = 'Tambahkan minimal satu jasa / part.';
        if ($kode !== '' && $this->db->where('kode', $kode)->where('id <>', $id)->count_all_results('tbl_af_paket')) $err[] = 'Kode paket sudah dipakai.';
        if ($err) $this->json(array('status' => false, 'pesan' => implode(' ', $err)));
        $row = array('kode' => $kode, 'nama' => mb_substr($nama, 0, 100), 'keterangan' => mb_substr(trim((string) $this->input->post('keterangan')), 0, 250), 'aktif' => $this->input->post('aktif') === 'N' ? 'N' : 'Y');
        $this->db->trans_start();
        if ($id) $this->db->where('id', $id)->update('tbl_af_paket', $row);
        else { $this->db->insert('tbl_af_paket', $row + array('dibuat_oleh' => (string) $this->session->userdata('full_name'), 'dibuat_pada' => date('Y-m-d H:i:s'))); $id = (int) $this->db->insert_id(); }
        $this->db->where('id_paket', $id)->delete('tbl_af_paket_item');
        $u = 0;
        foreach ($items as $it) {
            $k = trim((string) ($it['kode'] ?? ''));
            if ($k === '') continue;
            $this->db->insert('tbl_af_paket_item', array('id_paket' => $id, 'jenis' => ($it['jenis'] ?? '') === 'P' ? 'P' : 'S', 'kode' => mb_substr($k, 0, 50),
                'nama' => mb_substr(trim((string) ($it['nama'] ?? '')), 0, 150), 'qty' => max(0, (float) str_replace(',', '.', (string) ($it['qty'] ?? 1))), 'urut' => ++$u));
        }
        $this->db->trans_complete();
        $this->json(array('status' => $this->db->trans_status(), 'pesan' => $this->db->trans_status() ? 'Paket tersimpan.' : 'Gagal menyimpan.'));
    }

    public function hapus()
    {
        $this->wajib('delete');
        $id = (int) $this->input->post('id');
        $this->db->where('id_paket', $id)->delete('tbl_af_paket_item');
        $this->db->where('id', $id)->delete('tbl_af_paket');
        $this->json(array('status' => true, 'pesan' => 'Paket dihapus.'));
    }
}
