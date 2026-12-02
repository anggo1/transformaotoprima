<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mod_estimasi_penawaran extends CI_Model
{
    var $table = 'tbl_wh_barang';
    var $column_search = array('a.no_part','a.nama_part','a.satuan');
    var $column_order = array('null','a.no_part','a.nama_part','a.satuan');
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

        if (isset($_POST['order'])) // here order processing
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
        $this->db->select('a.*,b.kategori,c.satuan,d.type_mesin,e.kelompok');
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
        $this->db->select('a.*,b.kategori,c.satuan,d.type_mesin,e.kelompok,f.nama_sup,f.kode_cus');
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        $this->db->join('tbl_wh_satuan as c', 'c.id_satuan=a.satuan', 'left');
        $this->db->join('tbl_wh_type_mesin as d', 'd.id_type=a.type', 'left');
        $this->db->join('tbl_wh_kelompok as e', 'e.id_kelompok=a.kelompok', 'left');
        $this->db->join('tbl_wh_customer as f', 'f.id_supplier=a.supplier', 'left');
        $this->db->where('a.id_part', $id);
        return $this->db->get('tbl_wh_barang')->row();
    }
    public function select_supplier()
    {
        $sql = " SELECT * FROM tbl_wh_supplier";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function select_customer()
    {
        $sql = " SELECT * FROM tbl_wh_customer";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function deleteDetail_po($id)
    {
        $sql = "DELETE FROM tbl_wh_detail_estimasi_penawaran WHERE id_detail='" . $this->db->escape_str((string) $id) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    public function deleteKeterangan_po($id)
    {
        $sql = "DELETE FROM tbl_wh_detail_estimasi_penawaran_note WHERE id_detail_note='" . $this->db->escape_str((string) $id) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    public function insertNote($id)
    {        
        $sql_detil = "INSERT INTO tbl_wh_detail_estimasi_penawaran_note (id_estimasi_penawaran,remark) 
        VALUES ('".$this->db->escape_str((string) $id)."','Masa berlaku 7 hari'), 
        ('".$this->db->escape_str((string) $id)."','Stock sewaktu-waktu dapat berubah sesuai kebijakan'),
        ('".$this->db->escape_str((string) $id)."','Harga dapat berubah sewaktu-waktu'),
        ('".$this->db->escape_str((string) $id)."','Standar LOCO : Panjaitan, Cibitung, Osowilangun'),
        ('".$this->db->escape_str((string) $id)."','Term of Payment Cash Before Delivery'),
        ('".$this->db->escape_str((string) $id)."','Harga Sudah Termasuk Diskon'),
        ('".$this->db->escape_str((string) $id)."','Barga Belum termasuk ongkos kirim'),
        ('".$this->db->escape_str((string) $id)."','Harga Belum termasuk jasa'),
        ('".$this->db->escape_str((string) $id)."','Semua sparepart yang kami tawarkan original Merced...'),
        ('".$this->db->escape_str((string) $id)."','Jika ada sparepart yang Tidak Ready maka Indent'),
        ('".$this->db->escape_str((string) $id)."','Pembayaran harap ditransfer atau Bilyet Giro atas ...')";
        $this->db->query($sql_detil);
        return $this->db->affected_rows();
    }
    public function insertDetailPo($data)
    {
        $datenow = date("Y-m-d");
        $id=$data['id_estimasi_penawaran'];
		$harga=$data['harga_baru'];
		$harga_baru =str_replace(",","", $harga);
        $sql = "INSERT INTO tbl_wh_detail_estimasi_penawaran SET
            id_detail       ='',
            id_estimasi_penawaran           ='" . $this->db->escape_str((string) $data['id_estimasi_penawaran']) . "',
            no_part     ='" . $this->db->escape_str((string) $data['no_part']) . "',
            nama_part   ='" . $this->db->escape_str((string) $data['nama_part']) . "',
            satuan      ='" . $this->db->escape_str((string) $data['satuan']) . "',
            harga       ='" . $this->db->escape_str((string) $harga_baru). "',
            harga_net   ='" . $this->db->escape_str((string) $harga_baru). "',
            stok_akhir  ='" . $this->db->escape_str((string) $data['stok']) . "'";
        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    function update_detailDiskon($id, $diskon, $hrg_part)
    {
        $pct = max(0, min(100, (float) str_replace(array(' ', ','), array('', '.'), strip_tags((string) $diskon))));
        $r = $this->db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 0;
        $net = round((float) $r->harga * (1 - $pct / 100));
        $set = array('diskon' => $pct > 0 ? rtrim(rtrim(number_format($pct, 2, '.', ''), '0'), '.') : '', 'harga_net' => $net,
            'total_harga' => round($net * (float) $r->jumlah), 'total_diskon' => round(((float) $r->harga - $net) * (float) $r->jumlah));
        if ($this->db->field_exists('diskon_sumber', 'tbl_wh_detail_estimasi_penawaran')) $set['diskon_sumber'] = 'MANUAL';
        $this->db->where('id_detail', (int) $id)->update('tbl_wh_detail_estimasi_penawaran', $set);
        return $this->db->affected_rows();
    }
    function update_detailPo($id, $jml_part, $hrg_part)
    {
        $jml = (float) str_replace(array(' ', ','), array('', '.'), strip_tags((string) $jml_part));
        $r = $this->db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 0;
        $net = (float) $r->harga_net > 0 ? (float) $r->harga_net : (float) $r->harga;
        $this->db->where('id_detail', (int) $id)->update('tbl_wh_detail_estimasi_penawaran', array('jumlah' => $jml, 'sisa' => $jml,
            'total_harga' => round($net * $jml), 'total_diskon' => round(((float) $r->harga - $net) * $jml)));
        return $this->db->affected_rows();
    }
    function update_remark($id,$remark)
		{
			$sql_update = "UPDATE tbl_wh_detail_estimasi_penawaran SET remark ='".$this->db->escape_str((string) $remark)."' WHERE id_detail ='".$this->db->escape_str((string) $id)."'"; $this->db->query($sql_update);
		return $this->db->affected_rows();
			//return $data->row();
		}
    function insertRemark($id,$remark)
		{
			$sql_update = "INSERT tbl_wh_detail_estimasi_penawaran_note SET id_estimasi_penawaran = '".$this->db->escape_str((string) $id)."', remark ='".$this->db->escape_str((string) $remark)."'";
            $this->db->query($sql_update);
		return $this->db->affected_rows();
			//return $data->row();
		}
    public function insertDetail($kodePo, $koderef, $data)
    {
        $kodenya = "";
        $koderefnya = "";
        if (empty($data['id_estimasi_penawaran'])) {
            $kodenya = $kodePo;
            $koderefnya = $koderef;
        } else {
            $kodenya = $data['id_estimasi_penawaran'];
            $koderefnya = $data['kode_ref'];
        }
        $total_harga = $data['total_harga'];
        if (!empty($data['diskon'])) {
            $total_harga = $data['total_harga'] - $data['total_diskon'];
        }
        $datenow = date("Y-m-d");
        $sql = "INSERT INTO tbl_wh_detail_estimasi_penawaran SET
            id_detail       ='',
            id_estimasi_penawaran   ='" . $this->db->escape_str((string) $kodenya) . "',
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
        $sql = "SELECT * FROM tbl_wh_estimasi_penawaran 
        LEFT JOIN tbl_wh_customer ON tbl_wh_customer.kode_cus=tbl_wh_estimasi_penawaran.id_customer
        WHERE id_estimasi_penawaran ='".$this->db->escape_str((string) $id)."'";

        $data = $this->db->query($sql);
        return $data->result();
        //return $data->row();
    }
    public function select_detail($id)
    {
        $ci = get_instance();
                $query = "SELECT sum(total_harga) as total,b.ppn FROM tbl_wh_detail_estimasi_penawaran as a 
                    LEFT JOIN tbl_wh_estimasi_penawaran as b ON b.id_estimasi_penawaran=a.id_estimasi_penawaran
                    WHERE a.id_estimasi_penawaran='".$this->db->escape_str((string) $id)."'";
        $d_data = $ci->db->query($query)->row_array();
        $total       = $d_data['total'];
        $ppn       = $d_data['ppn'];
        if(empty($ppn)){
            $ppn = 0;
        }
        $total_ppn = $total * $ppn / 100;
        $grand_total = $total;
        $sql_update = "UPDATE tbl_wh_estimasi_penawaran SET
        t_ppn       ='".$this->db->escape_str((string) $total_ppn)."',
        sub_total   ='".$this->db->escape_str((string) $total)."',
        grand_total ='".$this->db->escape_str((string) $grand_total)."'
        WHERE id_estimasi_penawaran ='".$this->db->escape_str((string) $id)."'";

        $this->db->query($sql_update);

        $sql = "SELECT a.* 
        FROM tbl_wh_detail_estimasi_penawaran AS a
        WHERE a.id_estimasi_penawaran ='".$this->db->escape_str((string) $id)."' ORDER BY a.id_detail ASC";

        $data = $this->db->query($sql);
        return $data->result();
        //return $data->row();
    }
    public function select_keterangan($id)
    {
        $sql = "SELECT * FROM tbl_wh_detail_estimasi_penawaran_note WHERE id_estimasi_penawaran ='".$this->db->escape_str((string) $id)."' ORDER BY id_detail_note ASC";

        $data = $this->db->query($sql);
        return $data->result();
    }
    function updatePo($a, $b, $c, $d)
    {
        $sql = "UPDATE tbl_wh_estimasi_penawaran SET
        t_ppn       ='".$this->db->escape_str((string) $a)."',
        sub_total   ='".$this->db->escape_str((string) $b)."',
        grand_total ='".$this->db->escape_str((string) $c)."'
        WHERE id_estimasi_penawaran ='" . $this->db->escape_str((string) $data['id_estimasi_penawaran']) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
}