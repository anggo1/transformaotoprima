<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mod_inventory extends CI_Model
{

    var $table = 'tbl_wh_barang';
    var $column_search = array('a.no_part','a.nama_part','a.stok','a.lokasi','c.satuan','a.type','b.kategori','e.kelompok');
    var $column_order = array('null', 'a.no_part','a.nama_part','a.stok','a.lokasi','a.satuan','a.type','a.kategori','a.kelompok','a.id_barang');
    var $order = array('nama_part' => 'asc'); // default order 

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }
    private function _get_datatables_query($term = '')
    {

        $this->db->select('a.*,b.kategori,c.satuan,d.type AS type_mesin,e.kelompok,f.nama_sup');
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        $this->db->join('tbl_wh_satuan as c','c.id_satuan=a.satuan', 'left');
        $this->db->join('tbl_wh_type_mesin as d','d.id_type=a.type','left');
        $this->db->join('tbl_wh_kelompok as e','e.id_kelompok=a.kelompok','left');
        $this->db->join('tbl_wh_supplier as f', 'f.id_supplier=a.supplier', 'left');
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

    public function get_by_nama($link)
    {
        $this->db->select('id_submenu');
        $this->db->from('tbl_submenu');
        $this->db->where('link', $link);
        $query = $this->db->get();
        return $query->result();
    }
    function getAll()
    {
        $this->db->select('tbl_wh_barang');
        //$this->db->join('tbl_menu b','a.id_menu=b.id_menu');
        return $this->db->get('tbl_wh_barang a');
    }
    function select_by_id_part($id)
    {
        $this->db->select('*');
        $this->db->from('tbl_wh_barang');
        $this->db->where('tbl_wh_barang.id_barang=',$id);
        $data = $this->db->get();
        return $data->result();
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
    public function select_satuan()
    {
        $sql = " SELECT * FROM tbl_wh_satuan";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function select_kategori()
    {
        $sql = " SELECT * FROM tbl_wh_kategori";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function select_type()
    {
        $sql = " SELECT * FROM tbl_wh_type_mesin";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function select_kelompok()
    {
        $sql = " SELECT * FROM tbl_wh_kelompok";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function select_supplier()
    {
        $sql = " SELECT * FROM tbl_wh_supplier";

        $data = $this->db->query($sql);

        return $data->result();
    }
    function view_sparepart($id)
    {
        $this->db->select('a.*,b.kategori,c.satuan,d.type AS type_mesin,e.kelompok,f.kode_sup');
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        $this->db->join('tbl_wh_satuan as c','c.id_satuan=a.satuan', 'left');
        $this->db->join('tbl_wh_type_mesin as d','d.id_type=a.type', 'left');
        $this->db->join('tbl_wh_kelompok as e','e.id_kelompok=a.kelompok','left');
        $this->db->join('tbl_wh_supplier as f','f.id_supplier=a.supplier','left');
        $this->db->where('a.id_barang',$id);

        $data = $this->db->get();

        return $data->result();
    }
    function cetak_sparepart()
    {
        $this->db->select('a.*,b.kategori,c.satuan,d.type AS type_mesin,e.kelompok,f.kode_sup,f.nama_sup');
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        $this->db->join('tbl_wh_satuan as c','c.id_satuan=a.satuan', 'left');
        $this->db->join('tbl_wh_type_mesin as d','d.id_type=a.type', 'left');
        $this->db->join('tbl_wh_kelompok as e','e.id_kelompok=a.kelompok','left');
        $this->db->join('tbl_wh_supplier as f','f.id_supplier=a.supplier','left');

        $data = $this->db->get();

        return $data->result();
    }
    function insertSparepart($kode_part_auto,$idKel,$idTy,$data)
    {
        $sql = "INSERT INTO tbl_wh_barang SET
        id_barang   ='',
        no_part     ='".$this->db->escape_str((string) $kode_part_auto)."',
        nama_part   ='".$this->db->escape_str((string) $data['nama_part'])."',
        satuan      ='".$this->db->escape_str((string) $data['satuan'])."',
        minstok_a   ='".$this->db->escape_str((string) $data['minstok_a'])."',
        minstok_p   ='".$this->db->escape_str((string) $data['minstok_p'])."',
        kelompok    ='".$this->db->escape_str((string) $idKel)."',
        type        ='".$this->db->escape_str((string) $idTy)."',
        lokasi      ='".$this->db->escape_str((string) $data['lokasi'])."',
        supplier    ='".$this->db->escape_str((string) $data['supplier'])."',
        ket         ='".$this->db->escape_str((string) $data['ket'])."',
        std_pakai   ='".$this->db->escape_str((string) $data['std_pakai'])."'";

		$this->db->query($sql);

		return $this->db->affected_rows();
    }
    function updateSparepart($idKel,$idTy,$data)
    {
        $sql = "UPDATE tbl_wh_barang SET
        no_part     ='".$this->db->escape_str((string) $data['no_part'])."',
        nama_part   ='".$this->db->escape_str((string) $data['nama_part'])."',
        satuan      ='".$this->db->escape_str((string) $data['satuan'])."',
        minstok_a   ='".$this->db->escape_str((string) $data['minstok_a'])."',
        minstok_p   ='".$this->db->escape_str((string) $data['minstok_p'])."',
        type        ='".$this->db->escape_str((string) $idTy)."',
        kelompok    ='".$this->db->escape_str((string) $idKel)."',
        lokasi      ='".$this->db->escape_str((string) $data['lokasi'])."',
        supplier    ='".$this->db->escape_str((string) $data['supplier'])."',
        ket         ='".$this->db->escape_str((string) $data['ket'])."',
        std_pakai   ='".$this->db->escape_str((string) $data['std_pakai'])."'
        WHERE id_barang='".$this->db->escape_str((string) $data['id_barang'])."'";

		$this->db->query($sql);

		return $this->db->affected_rows();
    }
    function updateStok( $data)
    {
        $stok=$data['stok_a'] + $data['stok_p'];
        $sql = "UPDATE tbl_wh_barang SET
        stok_a  ='".$this->db->escape_str((string) $data['stok_a'])."',
        stok_p  ='".$this->db->escape_str((string) $data['stok_p'])."',
        stok    ='".$this->db->escape_str((string) $stok)."'
        WHERE id_barang='".$this->db->escape_str((string) $data['id_barang'])."'";

		$this->db->query($sql);

		return $this->db->affected_rows();
    }

    function get_sparepart($id)
    {
        $this->db->where('id_barang', $id);
        return $this->db->get('tbl_wh_barang')->row();
    }

    function edit_submenu($id)
    {
        $this->db->where('nip', $id);
        return $this->db->get('tbl_pegawai');
    }

    function insertsubmenu($tabel, $data)
    {
        $insert = $this->db->insert($tabel, $data);
        return $insert;
    }

    function insert_akses_submenu($tbl_akses_submenu, $data)
    {
        $insert = $this->db->insert($tbl_akses_submenu, $data);
        return $insert;
    }

    function deletePart($id)
    {
        $sql = "DELETE FROM tbl_wh_barang WHERE id_barang='".$this->db->escape_str((string) $id)."'";

		$this->db->query($sql);

		return $this->db->affected_rows();
    }
}

/* End of file Mod_pegawai.php */