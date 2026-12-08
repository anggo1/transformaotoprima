<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mod_part_keluar_wo extends CI_Model
{
   
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    function get_po()
    {
        $this->db->select('a.*,b.*');
        $this->db->from('tbl_wh_po as a');
        $this->db->join('tbl_wh_supplier as b','b.id_supplier=a.supplier','left');
        //$this->db->where('status', 'N');
		$data = $this->db->get();

		return $data->result();
    }
    function get_sup()
    {
        $this->db->select('*');
        $this->db->from('tbl_wh_supplier');
        //$this->db->where('status', 'N');
		$data = $this->db->get();

		return $data->result();
    }
    function get_kota()
    {
        $this->db->select('*');
        $this->db->from('tbl_kota');
        //$this->db->where('status', 'N');
		$data = $this->db->get();

		return $data->result();
    }
    function select_part()
    {
        $sql    = "SELECT a.*,b.stok_jkt,b.stok_cbt,b.stok_sby,c.*,d.satuan 
        FROM tbl_af_estimasi_penawaran AS a 
        LEFT JOIN tbl_wh_barang AS b ON a.no_part=b.no_part
        LEFT JOIN tbl_wh_po AS c ON a.id_po=c.id_po
        LEFT JOIN tbl_wh_satuan AS d ON d.id_satuan=b.satuan
        WHERE a.wo_no = '".$this->db->escape_str((string) $wo_na)."'" ;
        $data = $this->db->query($sql);


        return $data->result();
    }
    /** v28: tabel WO yang di-skip gudang (data percobaan / stok kosong) agar tidak tampil lagi */
    public function skema_skip()
    {
        if ( ! $this->db->table_exists('tbl_wh_wo_skip'))
            $this->db->query("CREATE TABLE IF NOT EXISTS tbl_wh_wo_skip (wo_no varchar(25) NOT NULL, alasan varchar(255) NOT NULL DEFAULT '', oleh varchar(50) NOT NULL DEFAULT '', pada datetime NULL DEFAULT NULL, PRIMARY KEY (wo_no)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    function select_wo($skip = false)
    {
        $this->skema_skip();
        // v28: kolom status WO (close / open) & sembunyikan WO yang di-skip
        $sql = "SELECT a.*, b.tgl_estimasi_penawaran, b.received_by, b.id_customer, d.nama_cus, e.nik, e.nama, e.kode_pr, s.alasan AS skip_alasan, s.oleh AS skip_oleh, s.pada AS skip_pada,
            (SELECT COUNT(*) FROM tbl_wh_detail_part_keluar_service k WHERE k.wo_no = a.wo_no) AS n_keluar
        FROM tbl_after_sales AS a
        LEFT JOIN tbl_af_estimasi_penawaran AS b ON b.wo_no=a.wo_no
        LEFT JOIN tbl_customer AS d ON d.kode_cus=b.id_customer
        LEFT JOIN tbl_after_sales_part_request AS e ON e.wo_no=a.wo_no
        LEFT JOIN tbl_wh_wo_skip AS s ON s.wo_no=a.wo_no
        WHERE (a.part_request ='Y' OR a.part_request ='P') AND s.wo_no IS " . ($skip ? 'NOT NULL' : 'NULL') . " GROUP BY a.wo_no ORDER BY a.status = 'F' DESC, a.date_open_wo DESC" ;
        return $this->db->query($sql)->result();
    }

    public function skip_wo($wo_no, $alasan, $user, $batal = false)
    {
        $this->skema_skip();
        if ($batal) { $this->db->where('wo_no', $wo_no)->delete('tbl_wh_wo_skip'); return true; }
        $this->db->replace('tbl_wh_wo_skip', array('wo_no' => mb_substr($wo_no, 0, 25), 'alasan' => mb_substr($alasan, 0, 255), 'oleh' => mb_substr($user, 0, 50), 'pada' => date('Y-m-d H:i:s')));
        return true;
    }
    function cari_barang($wo_no)
    {
        //$tgl   = explode('-', $tgl_po);
        //$tglnya = $tgl[2] . "-" . $tgl[1] . "-" . $tgl[0] . "";
        $sql    = "SELECT a.wo_no,a.date_open_wo,c.id_detail,c.harga_net,c.harga,c.diskon, c.jumlah,c.jml_masuk,c.sisa, f.kode_pr, f.nik, f.nama AS petugas, d.nama_cus,e.*
        FROM tbl_after_sales AS a
        LEFT JOIN tbl_af_estimasi_penawaran AS b ON b.wo_no=a.wo_no
        LEFT JOIN tbl_af_detail_estimasi_penawaran AS c ON c.wo_no=a.wo_no
        LEFT JOIN tbl_customer AS d ON d.kode_cus=b.id_customer
        LEFT JOIN tbl_wh_barang AS e ON e.no_part=c.no_part
        LEFT JOIN tbl_after_sales_part_request AS f ON f.wo_no=a.wo_no
        WHERE a.part_request ='Y' AND c.validasi_jenis='P' AND a.wo_no='".$this->db->escape_str((string) $wo_no)."' GROUP BY c.id_detail  " ;
        $data = $this->db->query($sql);


        return $data->result();
    }
    function select_part_nopo()
    {
        $sql    = "SELECT * FROM tbl_wh_barang" ;
        $data = $this->db->query($sql);


        return $data->result();
    }
    function select_nopo($tgl_po)
    {
        $tgl   = explode('-', $tgl_po);
        $tglnya = $tgl[2] . "-" . $tgl[1] . "-" . $tgl[0] . "";
        //$this->db->where('tgl_po',$tglnya);
        //return $this->db->get('tbl_wh_po')->row();

        $sql    = "SELECT kode_po FROM tbl_wh_po WHERE tgl_po='".$this->db->escape_str((string) $tglnya)."'" ;
        $data   = $this->db->query($sql);


        return $data->result();
    }
    function get_part($id)
    {
        $sql    = "SELECT * FROM tbl_wh_barang 
        WHERE no_part='".$this->db->escape_str((string) $id)."'" ;
        $data = $this->db->query($sql);
        return $data->result();
    }
    public function select_detail($id)
    {

        $this->db->select('a.*,b.*', FALSE);
        $this->db->from('tbl_wh_detail_part_masuk as a');
        $this->db->join('tbl_wh_barang as b','b.no_part=a.no_part','left');
        $this->db->where('a.id_masuk', $id);
        $this->db->order_by('a.id_detail', 'ASC');
        $query_result = $this->db->get();
        return $data = $query_result->result();
    }
 
    /** kode transaksi keluar WO: SBY-yymm0001 */
    public function kode_baru($tgl)
    {
        $lok = $this->session->userdata('lokasi');
        $kd = $lok == 'Cibitung' ? 'CBT-' : ($lok == 'Jakarta' ? 'JKT-' : ($lok == 'Surabaya' ? 'SBY-' : ''));
        $aw = $kd . date('ym', strtotime($tgl) ?: time());
        $max = 0;
        foreach ($this->db->select('kode_keluar')->like('kode_keluar', $aw, 'after')->get('tbl_wh_part_keluar_service')->result() as $r) {
            $sisa = substr($r->kode_keluar, strlen($aw));
            if (preg_match('/^(\d+)$/', $sisa, $m) && (int) $m[1] > $max) $max = (int) $m[1];
        }
        return $aw . sprintf('%04d', $max + 1);
    }
    /** simpan detail part keluar WO & tandai part request selesai */
    public function simpan_detail($wo_no, $kode_keluar, $rows, $tgl)
    {
        $lok = $this->session->userdata('lokasi');
        $data = array();
        foreach ($rows as $r) {
            if (trim((string) $r->no_part) === '' || (float) $r->jumlah <= 0) continue;
            $data[] = array(
                'kode_keluar' => $kode_keluar, 'wo_no' => $wo_no, 'no_part' => $r->no_part, 'nama_part' => (string) $r->nama_part,
                'jumlah' => (float) $r->jumlah, 'harga_penawaran' => (float) $r->harga_net, 'harga' => (float) $r->harga,
                'jml_keluar' => (float) $r->jumlah, 'sisa' => 0, 'status' => 'Y', 'lokasi' => $lok, 'tgl_keluar' => $tgl);
        }
        if ($data) $this->db->insert_batch('tbl_wh_detail_part_keluar_service', $data);
        $this->db->where('wo_no', $wo_no)->update('tbl_after_sales', array('part_request' => 'F'));
        return count($data);
    }
    public function detail_keluar($kode_keluar)
    {
        return $this->db->select('a.*, b.nama_part AS nama_barang, b.satuan', false)->from('tbl_wh_detail_part_keluar_service a')
            ->join('tbl_wh_barang b', 'b.no_part = a.no_part', 'left')->where('a.kode_keluar', $kode_keluar)
            ->order_by('a.id_detail_keluar_service', 'ASC')->get()->result();
    }
    /** customer & Purchase Order No. bawaan untuk WO */
    public function info_wo($wo_no)
    {
        $o = array('nama_cus' => '', 'alamat' => '', 'telp' => '', 'po_no' => (string) $wo_no);
        $wo = $this->db->get_where('tbl_after_sales', array('wo_no' => $wo_no), 1)->row();
        if ( ! $wo) return $o;
        $c = $this->db->get_where('tbl_customer', array('kode_cus' => $wo->customer), 1)->row();
        if ( ! $c) {
            $e = $this->db->get_where('tbl_af_estimasi_penawaran', array('wo_no' => $wo_no), 1)->row();
            if ($e) $c = $this->db->get_where('tbl_customer', array('kode_cus' => $e->id_customer), 1)->row();
        }
        $o['nama_cus'] = $c ? $c->nama_cus : $wo->customer_name;
        $o['alamat'] = $c ? trim($c->alamat . ($c->kota !== '' && stripos($c->alamat, $c->kota) === false ? ' ' . $c->kota : '')) : '';
        $o['telp'] = $c ? ($c->no_tlp ?: $c->tlp_person) : '';
        $jenis = array('C' => '', 'W' => 'WARRANTY', 'GW' => 'GOODWILL', 'I' => 'INTERNAL');
        $j = $jenis[$wo->status_service] ?? '';
        $rangka = trim((string) ($wo->vin ?: $wo->fin));
        $o['po_no'] = $j !== '' ? trim($j . ' ' . $rangka) : 'WO ' . $wo_no;
        return $o;
    }
    function select_by_id($id)
    {
        $this->db->select('a.*,b.*', FALSE);
        $this->db->from('tbl_wh_part_keluar_service as a');
        $this->db->join('tbl_wh_detail_part_keluar_service as b','b.kode_keluar=a.kode_keluar','left');
        $this->db->where('a.kode_keluar', $id);
        $query_result = $this->db->get();
        return $data = $query_result->result();
    }
    function select_by_id2($id)
    {
    $this->db->select('a.*,b.*,c.*', FALSE);
    $this->db->from('tbl_wh_part_masuk as a');
    $this->db->join('tbl_wh_detail_part_masuk as b','b.id_masuk=a.id_masuk','left');
    $this->db->join('tbl_wh_supplier as c','c.kode_sup=a.kode_sup','left');
    $this->db->where('a.id_masuk', $id);
    $query_result = $this->db->get();
    return $data = $query_result->result();
    }
    function select_detail_cetak($id)
    {
        $this->db->select('a.*,b.*,c.satuan AS nama_satuan', FALSE);
        $this->db->from('tbl_wh_detail_part_masuk as a');
        $this->db->join('tbl_wh_barang as b','b.no_part=a.no_part','left');
        $this->db->join('tbl_wh_satuan as c','c.id_satuan=b.satuan','left');
        $this->db->where('a.id_masuk', $id);
        $this->db->order_by('a.id', 'ASC');

        $query_result = $this->db->get();
        return $data = $query_result->result();
    }
    public function deleteDetail($id)
    {
        $sql = "DELETE FROM tbl_wh_detail_part_masuk WHERE id='" . $this->db->escape_str((string) $id) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    public function deletepartDetail($id,$sisa)
    {
        $sql = "UPDATE tbl_wh_detail_po SET sisa='".$this->db->escape_str((string) $sisa)."', status='P' WHERE id_detail='".$this->db->escape_str((string) $id)."'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }

    function update_part($id,$jumlah,$jml_keluar)
		{
		$jml =str_replace(" ","", $jml_keluar);
		$sisa =$jumlah - $jml_keluar;
        if($sisa == 0){
            $sql_update = "UPDATE tbl_af_detail_estimasi_penawaran SET sisa = '".$this->db->escape_str((string) $sisa)."', status_part='P', jml_masuk ='".$this->db->escape_str((string) $jml)."' WHERE id_detail ='".$this->db->escape_str((string) $id)."'"; $this->db->query($sql_update);
        }else{
		    $sql_update = "UPDATE tbl_af_detail_estimasi_penawaran SET sisa = '".$this->db->escape_str((string) $sisa)."', jml_masuk ='".$this->db->escape_str((string) $jml)."' WHERE id_detail ='".$this->db->escape_str((string) $id)."'"; $this->db->query($sql_update);
        }
		return $this->db->affected_rows();
			//return $data->row();
		}
}