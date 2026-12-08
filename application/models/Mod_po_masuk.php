<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mod_po_masuk extends CI_Model
{
    var $table = 'tbl_wh_barang';
    var $column_search = array('a.no_part','a.nama_part','a.satuan');
    var $column_order = array('a.id_part','a.no_part','a.nama_part','a.satuan');
    var $order = array('id_part' => 'desc'); // default order 

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }
    private function _get_datatables_query($term = '')
    {

        $this->db->select('a.*');
        $this->db->from('tbl_wh_barang as a');
        $i = 0;

        foreach ($this->column_search as $item) // loop column 
        {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $this->db->group_start(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $this->db->like($item, $_POST['search']['value']);
                } else {
                    $this->db->or_like($item, $_POST['search']['value']);
                }

                if (count($this->column_search) - 1 == $i) //last loop
                    $this->db->group_end(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order']) && isset($this->column_order[$_POST['order']['0']['column']])) // here order processing
        {
            $this->db->order_by($this->column_order[$_POST['order']['0']['column']], $_POST['order']['0']['dir']);
        } else if (isset($this->order)) {
            $order = $this->order;
            $this->db->order_by(key($order), $order[key($order)]);
        }
    }

    function get_datatables()
    {
        $term = $_REQUEST['search']['value'];
        $this->_get_datatables_query($term);
        if ($_POST['length'] != -1)
            $this->db->limit($_POST['length'], $_POST['start']);
        $query = $this->db->get();
        return $query->result();
    }

    function count_filtered()
    {
        $term = $_REQUEST['search']['value'];
        $this->_get_datatables_query($term);
        $query = $this->db->get();
        return $query->num_rows();
    }

    public function count_all()
    {

        $this->db->from('tbl_wh_barang as a');
        //$this->db->join('tbl_menu as b','a.id_menu=b.id_menu');
        return $this->db->count_all_results();
    }
    function select_part($sup)
    {
        $this->db->select('a.*,b.kategori,c.satuan,d.type AS type_mesin,e.kelompok');
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        $this->db->join('tbl_wh_satuan as c', 'c.id_satuan=a.satuan', 'left');
        $this->db->join('tbl_wh_type_mesin as d', 'd.id_type=a.type', 'left');
        $this->db->join('tbl_wh_kelompok as e', 'e.id_kelompok=a.kelompok', 'left');
        $this->db->where('a.supplier', $sup);
        $data = $this->db->get();
        return $data->result();
    }
    function get_part($id)
    {
        $this->db->select('a.*,b.kategori,c.satuan,d.type AS type_mesin,e.kelompok,NULL AS nama_sup,NULL AS kode_cus', FALSE);
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        $this->db->join('tbl_wh_satuan as c', 'c.id_satuan=a.satuan', 'left');
        $this->db->join('tbl_wh_type_mesin as d', 'd.id_type=a.type', 'left');
        $this->db->join('tbl_wh_kelompok as e', 'e.id_kelompok=a.kelompok', 'left');
        $this->db->where('a.id_part', $id);
        return $this->db->get()->row();
    }
    public function select_supplier()
    {
        $sql = "SELECT * FROM (SELECT id_cus AS id_customer, kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person FROM tbl_customer) AS tbl_wh_customer ORDER BY nama_cus";

        $data = $this->db->query($sql);

        return $data->result();
    }
    
    public function select_customer()
    {
        $sql = "SELECT * FROM (SELECT id_cus AS id_customer, kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person FROM tbl_customer) AS tbl_wh_customer ORDER BY nama_cus";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function deleteDetail_po($id)
    {
        $sql = "DELETE FROM tbl_wh_detail_po_masuk WHERE id_detail='" . $this->db->escape_str((string) $id) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    /** tambah part ke PO masuk; harga jual dari aturan gudang (READY = DNP + margin, INDENT = Price List) */
    public function insertDetailPo($data, $qty = 1, $harga = null, $remark = null)
    {
        $this->load->library('gudang');
        $b = $this->gudang->barang($data['no_part'] ?? '');
        if ( ! $b) return 0;
        $hj = $this->gudang->harga_jual($b);
        $h = $harga === null ? $hj['harga'] : round((float) $harga);
        $this->db->insert('tbl_wh_detail_po_masuk', array(
            'id_po_masuk' => (string) $data['id_po_masuk'],
            'no_part'     => $b->no_part,
            'nama_part'   => $b->nama_part,
            'satuan'      => $b->satuan,
            'harga'       => $h,
            'jumlah'      => (float) $qty,
            'sisa'        => (float) $qty,
            'total_harga' => round($h * (float) $qty),
            'stok_akhir'  => (string) ($hj['stok'] + 0),
            'status'      => 'N',
            'remark'      => $remark === null ? $hj['ket'] : (string) $remark,
        ));
        return $this->db->affected_rows();
    }
    /** salin part + harga net + qty dari estimasi penawaran */
    public function ambil_penawaran($id_po, $id_pen)
    {
        $h = $this->db->get_where('tbl_wh_estimasi_penawaran', array('id_estimasi_penawaran' => $id_pen), 1)->row();
        if ( ! $h) return array('status' => false, 'pesan' => 'Penawaran tidak ditemukan.');
        $rows = $this->db->order_by('id_detail', 'ASC')->get_where('tbl_wh_detail_estimasi_penawaran', array('id_estimasi_penawaran' => $id_pen))->result();
        $n = 0; $gagal = array();
        foreach ($rows as $r) {
            $harga = (float) $r->harga_net > 0 ? $r->harga_net : $r->harga;
            if ($this->insertDetailPo(array('id_po_masuk' => $id_po, 'no_part' => $r->no_part), (float) $r->jumlah, $harga, $r->remark)) $n++;
            else $gagal[] = $r->no_part;
        }
        return array('status' => $n > 0, 'pesan' => $gagal ? 'Tidak ada di master barang: ' . implode(', ', $gagal) : ($n ? '' : 'Penawaran ini belum punya part.'),
            'customer' => $h->id_customer, 'no_penawaran' => $h->kode_estimasi_penawaran);
    }
    function update_harga($id, $harga)
    {
        $r = $this->db->get_where('tbl_wh_detail_po_masuk', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 0;
        $this->db->where('id_detail', (int) $id)->update('tbl_wh_detail_po_masuk', array('harga' => round($harga), 'total_harga' => round($harga * (float) $r->jumlah)));
        return 1;
    }
    function update_detailPo($id,$jml_part,$hrg_part)
    {
        $this->load->library('gudang');
        $jml = Gudang::angka($jml_part);
        $r = $this->db->get_where('tbl_wh_detail_po_masuk', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 0;
        $this->db->where('id_detail', (int) $id)->update('tbl_wh_detail_po_masuk', array('jumlah' => $jml, 'sisa' => $jml, 'total_harga' => round((float) $r->harga * $jml)));
        return $this->db->affected_rows();
    }
    function update_remark($id,$remark)
		{			
			$sql_update = "UPDATE tbl_wh_detail_po_masuk SET remark ='".$this->db->escape_str((string) $remark)."' WHERE id_detail ='".$this->db->escape_str((string) $id)."'"; $this->db->query($sql_update);
			
		return $this->db->affected_rows();
			//return $data->row();
		}
    public function insertDetail($kodePo, $koderef, $data)
    {
        $kodenya = "";
        $koderefnya = "";
        if (empty($data['id_po_masuk'])) {
            $kodenya = $kodePo;
            $koderefnya = $koderef;
        } else {
            $kodenya = $data['id_po_masuk'];
            $koderefnya = $data['kode_ref'];
        }
        $total_harga = $data['total_harga'];
        if (!empty($data['diskon'])) {
            $total_harga = $data['total_harga'] - $data['total_diskon'];
        }
        $datenow = date("Y-m-d");
        $sql = "INSERT INTO tbl_wh_detail_po_masuk SET
            id_detail       ='',
            id_po_masuk   ='" . $this->db->escape_str((string) $kodenya) . "',
            kode_po         ='" . $this->db->escape_str((string) $koderefnya) . "',
            no_part         ='" . $this->db->escape_str((string) $data['no_part']) . "',
            nama_part       ='" . $this->db->escape_str((string) $data['nama_part']) . "',
            harga_baru           ='" . $this->db->escape_str((string) $data['harga_baru']) . "',
            jumlah          ='" . $this->db->escape_str((string) $data['jumlah']) . "',
            diskon          ='" . $this->db->escape_str((string) $data['diskon']) . "',
            total_diskon    ='" . $this->db->escape_str((string) $data['total_diskon']) . "',
            total_harga     ='".$this->db->escape_str((string) $total_harga)."',
            stok_akhir     ='" . $this->db->escape_str((string) $data['stok_awal']) . "'";
        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    public function select_by_id($id)
    {
        $sql = "SELECT * FROM tbl_wh_po_masuk 
        LEFT JOIN (SELECT id_cus AS id_customer, kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person FROM tbl_customer) AS tbl_wh_customer ON tbl_wh_customer.kode_cus=tbl_wh_po_masuk.customer
        WHERE id_po_masuk ='".$this->db->escape_str((string) $id)."'";

        $data = $this->db->query($sql);
        return $data->result();
        //return $data->row();
    }
    public function select_detail($id)
    {
        $ci = get_instance();
                $query = "SELECT sum(total_harga) as total,b.ppn FROM tbl_wh_detail_po_masuk as a 
                    LEFT JOIN tbl_wh_po_masuk as b ON b.id_po_masuk=a.id_po_masuk
                    WHERE a.id_po_masuk='".$this->db->escape_str((string) $id)."'";
        $d_data = $ci->db->query($query)->row_array();
        $total       = $d_data['total'];
        //$ppn       = $d_data['ppn'];
        //$total_ppn = $total * $ppn / 100;
        $grand_total = $total;
        $sql_update = "UPDATE tbl_wh_po_masuk SET
        sub_total   ='".$this->db->escape_str((string) $total)."',
        grand_total ='".$this->db->escape_str((string) $grand_total)."'
        WHERE id_po_masuk ='".$this->db->escape_str((string) $id)."'";

        $this->db->query($sql_update);

        $sql = "SELECT a.* 
        FROM tbl_wh_detail_po_masuk AS a
        WHERE a.id_po_masuk ='".$this->db->escape_str((string) $id)."' ORDER BY a.id_detail ASC";

        $data = $this->db->query($sql);
        return $data->result();
        //return $data->row();
    }
    function updatePo($a, $b, $c, $d)
    {
        $sql = "UPDATE tbl_wh_po_masuk SET
        t_ppn       ='".$this->db->escape_str((string) $a)."',
        sub_total   ='".$this->db->escape_str((string) $b)."',
        grand_total ='".$this->db->escape_str((string) $c)."'
        WHERE id_po_masuk ='" . $this->db->escape_str((string) $data['id_po_masuk']) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
}
