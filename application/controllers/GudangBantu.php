<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Endpoint bantuan modul Gudang (v17): nomor Surat Jalan & daftar penawaran.
 * Dipakai halaman Barang Keluar WO / PO / Non PO dan PO Masuk.
 */
class GudangBantu extends MY_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library('gudang');
        $this->load->helper('tgl_indo_helper');
    }

    /** saran nomor SJ berikutnya (GET tgl=dd-mm-yyyy) */
    public function saranSj()
    {
        $tgl = Gudang::tgl_db($this->input->get('tgl'));
        $this->json(array('status' => true, 'no_sj' => $this->gudang->saran_no_sj($tgl ?: null)));
    }

    /** cek nomor SJ sudah dipakai atau belum (POST no_sj) */
    public function cekSj()
    {
        $e = $this->gudang->cek_no_sj($this->input->post('no_sj'));
        $this->json(array('status' => $e === '', 'pesan' => $e));
    }

    /** daftar estimasi penawaran gudang (modal pilih penawaran) */
    public function daftarPenawaran()
    {
        $kolDo = $this->db->field_exists('no_do', 'tbl_wh_estimasi_penawaran') ? 'e.no_do' : "''";
        $sql = "SELECT e.id_estimasi_penawaran, e.kode_estimasi_penawaran, e.tgl_estimasi_penawaran, e.id_customer, e.ppn,
                    e.sub_total, $kolDo AS no_do, c.nama_cus, c.kota,
                    (SELECT COUNT(*) FROM tbl_wh_detail_estimasi_penawaran d WHERE d.id_estimasi_penawaran = e.id_estimasi_penawaran) AS jml_item
                FROM tbl_wh_estimasi_penawaran e
                LEFT JOIN tbl_customer c ON c.kode_cus = e.id_customer
                ORDER BY e.tgl_estimasi_penawaran DESC, e.id_estimasi_penawaran DESC
                LIMIT 1000";
        $data['dataPenawaran'] = $this->db->query($sql)->result();
        $this->load->view('warehouse/data_pilih_penawaran', $data);
    }
}
