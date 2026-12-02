<?php 
defined('BASEPATH') OR exit('No direct script access allowed');

class Mod_chasis extends CI_Model
{
	var $table = 'tbl_mk_chasis';
	var $column_search = array('tgl_masuk','retail','type_body','no_rangka','no_mesin','sales','gesekan','thn_produksi','nama_customer','pengiriman'); 
	var $column_order = array('null','tgl_masuk','retail','type_body','no_rangka','no_mesin','sales','gesekan','thn_produksi','nama_customer','pengiriman');
	var $order = array('chasis_id' => 'desc'); 
	function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

		private function _get_datatables_query()
	{
		
		$this->db->from('tbl_mk_chasis');
		$i = 0;

	foreach ($this->column_search as $item) // loop column 
	{
	if($_POST['search']['value']) // if datatable send POST for search
	{

	if($i===0) // first loop
	{
	$this->db->group_start(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
	$this->db->like($item, $_POST['search']['value']);
	}
	else
	{
		$this->db->or_like($item, $_POST['search']['value']);
		$this->db->or_like($item, $_POST['search']['value']);
	} 

		if(count($this->column_search) - 1 == $i) //last loop
		$this->db->group_end(); //close bracket
	}
	$i++;
	}

		if(isset($_POST['order'])) // here order processing
		{
			$this->db->order_by($this->column_order[$_POST['order']['0']['column']], $_POST['order']['0']['dir']);
		} 
		else if(isset($this->order))
		{
			$order = $this->order;
			$this->db->order_by(key($order), $order[key($order)]);
		}
	}

	function get_datatables()
	{
		$this->_get_datatables_query();
		if($_POST['length'] != -1)
			$this->db->limit($_POST['length'], $_POST['start']);
		$query = $this->db->get();
		return $query->result();
	}

	function count_filtered()
	{
		$this->_get_datatables_query();
		$query = $this->db->get();
		return $query->num_rows();
	}

	function count_all()
	{
		$this->db->from('tbl_mk_chasis');
		return $this->db->count_all_results();
	}
	
	public function get_by_nama($link)
    {
        $this->db->select('id_submenu');
        $this->db->from('tbl_submenu');
        $this->db->where('link', $link);
        $query = $this->db->get();
        return $query->result();
    }
    function select_by_level($idlevel, $id_sub)
    {
        $this->db->select('*');
        $this->db->from('tbl_akses_submenu');
        //$this->db->join('tbl_akses_submenu','tbl_akses_submenu.id_submenu=tbl_akses_menu.id_menu','inner');
        $this->db->where('tbl_akses_submenu.id_level=',$idlevel);
        $this->db->where('tbl_akses_submenu.id_submenu=',$id_sub);
        $data = $this->db->get();
        return $data->result();
    }
    public function select_pool()
	{
		$this->db->select('*');
		$this->db->from('tbl_br_pool');
		$data = $this->db->get();
		return $data->result();
	}
	function select_by_id_chasis($id)
    {
        $this->db->select('*');
        $this->db->from('tbl_mk_chasis');
        $this->db->where('tbl_mk_chasis.chasis_id=',$id);
        $data = $this->db->get();
        return $data->result();
    }
	/** kode & nama customer dari master (tbl_customer); kosong = unit stok */
	private function customer($data)
	{
		$k = trim((string) (isset($data['kode_cus']) ? $data['kode_cus'] : ''));
		if ($k === '' || ! $this->db->field_exists('kode_cus', 'tbl_mk_chasis')) return '';
		$c = $this->db->select('kode_cus, nama_cus')->get_where('tbl_customer', array('kode_cus' => $k), 1)->row();
		if ( ! $c) return '';
		return ",\n        kode_cus ='" . $this->db->escape_str($c->kode_cus) . "', nama_customer ='" . $this->db->escape_str($c->nama_cus) . "'";
	}
	/** saat ubah: isi / kosongkan customer sesuai pilihan */
	private function kosongkan_customer($data)
	{
		if ( ! array_key_exists('kode_cus', $data) || ! $this->db->field_exists('kode_cus', 'tbl_mk_chasis')) return '';
		$x = $this->customer($data);
		return $x !== '' ? $x : ",\n        kode_cus ='', nama_customer =''";
	}
	function insertChasis($data)
    {
	$tgl_input = date('Y-m-d H:i:s');
	$tgl_masuk = $data['tgl_masuk'];
    $tgl1 = explode('-', $tgl_masuk);
    $tgl_masuknya = $tgl1[2] . "-" . $tgl1[1] . "-" . $tgl1[0] . "";
        $sql = "INSERT INTO tbl_mk_chasis SET
        tgl_masuk		='".$this->db->escape_str((string) $tgl_masuknya)."',
        type_body 			='".$this->db->escape_str((string) $data['type_body'])."',
        no_rangka 		='".$this->db->escape_str((string) $data['no_rangka'])."',
        no_mesin  		='".$this->db->escape_str((string) $data['no_mesin'])."',
        thn_produksi	='".$this->db->escape_str((string) $data['thn_produksi'])."',
        status_chasis  	='S',
        tgl_input  		='".$this->db->escape_str((string) $tgl_input)."',
        jumlah  		='".$this->db->escape_str((string) $data['jumlah'])."',
        keterangan 		='".$this->db->escape_str((string) $data['keterangan'])."',
        user  			='".$this->db->escape_str((string) $data['user'])."'" . $this->customer($data) . "
		";

		$this->db->query($sql);

		return $this->db->affected_rows();
    }
    function updateChasis( $data)
    {
        $tgl_input = date('Y-m-d H:i:s');
        $sql = "UPDATE tbl_mk_chasis SET
        retail 			='".$this->db->escape_str((string) $data['retail'])."',
        type_body 			='".$this->db->escape_str((string) $data['type_body'])."',
        no_rangka 		='".$this->db->escape_str((string) $data['no_rangka'])."',
        no_mesin  		='".$this->db->escape_str((string) $data['no_mesin'])."',
        thn_produksi	='".$this->db->escape_str((string) $data['thn_produksi'])."',
        status_chasis  	='S',
        tgl_input  		='".$this->db->escape_str((string) $tgl_input)."',
        jumlah  		='".$this->db->escape_str((string) $data['jumlah'])."',
        keterangan 		='".$this->db->escape_str((string) $data['keterangan'])."'" . $this->kosongkan_customer($data) . "
        WHERE chasis_id='".$this->db->escape_str((string) $data['chasis_id'])."'";

		$this->db->query($sql);

		return $this->db->affected_rows();
    }

        function get_bus($no_body)
    {   
        $this->db->where('no_body',$no_body);
        return $this->db->get('tbl_mk_chasis')->row();
    }

	function deleteChasis($id)
    {
        $sql = "DELETE FROM tbl_mk_chasis WHERE chasis_id='".$this->db->escape_str((string) $id)."'";

		$this->db->query($sql);

		return $this->db->affected_rows();
    }
	public function select_kodeBody($kode) {
        $query= $this->db->get_where('tbl_mk_chasis',array('no_body'=>$kode));
        return $query;
	}
    public function select_kelas()
	{
		$this->db->select('*');
		$this->db->from('tbl_br_kelas');
		$data = $this->db->get();
		return $data->result();
	}

}