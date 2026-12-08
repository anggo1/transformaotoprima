<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mod_sparepart extends CI_Model
{
    var $table = 'tbl_wh_barang';
    var $column_search = array('a.no_part','a.nama_part','a.satuan');
    var $column_order = array('null','a.no_part','a.nama_part','a.satuan');
    var $order = array('id_part' => 'asc'); // default order 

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
        $this->db->where('tbl_wh_barang.id_part=',$id);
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
        $this->db->select('a.*');
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        $this->db->where('a.id_part',$id);

        $data = $this->db->get();

        return $data->result();
    }
    function cetak_sparepart()
    {
        $this->db->select('a.*');
        $this->db->from('tbl_wh_barang as a');

        $data = $this->db->get();

        return $data->result();
    }
    /** akhiran kolom lokasi user: jkt / cbt / sby */
    private function sf()
    {
        $l = strtolower((string) $this->session->userdata('lokasi'));
        return array('jakarta' => 'jkt', 'cibitung' => 'cbt', 'surabaya' => 'sby')[$l] ?? '';
    }
    private static function angka($v)
    {
        $v = trim((string) $v);
        if ($v === '') return 0.0;
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) $v = str_replace('.', '', $v);
        $v = str_replace(',', '', $v);
        return is_numeric($v) ? (float) $v : 0.0;
    }
    private static function persen($v)
    {
        $v = str_replace(array('%', ' '), '', trim((string) $v));
        $v = str_replace(',', '.', $v);
        return is_numeric($v) ? max(0, min(100, (float) $v)) : 0.0;
    }
    /** kolom harga & diskon untuk lokasi user (v20: diskon Reguler / VOR / Courier) */
    private function kolom_lokasi($data)
    {
        $sf = $this->sf(); if ($sf === '') return array();
        $pl = round(self::angka($data['harga_pricelist'] ?? 0));
        $net = round(self::angka($data['harga_net'] ?? 0));
        $reg = self::persen($data['disc_reg'] ?? '');
        // DNP reguler kosong tapi price list & diskon reguler diisi -> dihitung otomatis
        if ($net <= 0 && $pl > 0 && $reg > 0) $net = round($pl * (1 - $reg / 100));
        $o = array('lok_' . $sf => (string) ($data['lokasi'] ?? ''), 'hrg_net_' . $sf => $net, 'price_list_' . $sf => $pl,
            'discount_' . $sf => $reg > 0 ? rtrim(rtrim(number_format($reg, 2, '.', ''), '0'), '.') : '');
        if ($this->db->field_exists('disc_vor_' . $sf, 'tbl_wh_barang')) {
            $o['disc_vor_' . $sf] = self::persen($data['disc_vor'] ?? '');
            $o['disc_cour_' . $sf] = self::persen($data['disc_cour'] ?? '');
        }
        return $o;
    }
    function insertSparepart($data)
    {
        $row = array(
            'no_part'   => (string) $data['no_part'],
            'nama_part' => (string) $data['nama_part'],
            'satuan'    => (string) ($data['satuan'] ?? ''),
            'kelompok'  => (string) ($data['kelompok'] ?? ''),
            'type'      => (string) ($data['type'] ?? ''),
            'kategori'  => (string) ($data['kategori'] ?? ''),
            'kode_sup'  => (string) ($data['supplier'] ?? ''),
            'std_pakai' => (string) ($data['std_pakai'] ?? ''),
        ) + $this->kolom_lokasi($data);
        $this->db->insert('tbl_wh_barang', $row);
        return $this->db->affected_rows();
    }
    function updateSparepart($data)
    {
        $row = array(
            'nama_part' => (string) $data['nama_part'],
            'satuan'    => (string) ($data['satuan'] ?? ''),
            'kelompok'  => (string) ($data['kelompok'] ?? ''),
            'type'      => (string) ($data['type'] ?? ''),
            'kategori'  => (string) ($data['kategori'] ?? ''),
            'kode_sup'  => (string) ($data['supplier'] ?? ''),
            'std_pakai' => (string) ($data['std_pakai'] ?? ''),
        ) + $this->kolom_lokasi($data);
        $this->db->where('id_part', (int) $data['id_part'])->update('tbl_wh_barang', $row);
        return max(1, $this->db->affected_rows());
    }
    function updateStok($data)
    {
        
        $idlokasi = $this->session->userdata['lokasi'];
        $id = $data['id_part'];
        if($idlokasi=='Jakarta'){
        $sql = "UPDATE tbl_wh_barang SET
        stok_jkt  ='".$this->db->escape_str((string) $data['stok'])."',
        lok_jkt  ='".$this->db->escape_str((string) $data['lokasi'])."'
        WHERE id_part='".$this->db->escape_str((string) $data['id_part'])."'";
        }if($idlokasi=='Cibitung'){
        $sql = "UPDATE tbl_wh_barang SET
        stok_cbt  ='".$this->db->escape_str((string) $data['stok'])."',
        lok_cbt  ='".$this->db->escape_str((string) $data['lokasi'])."'
        WHERE id_part='".$this->db->escape_str((string) $data['id_part'])."'";
        }if($idlokasi=='Surabaya'){
        $sql = "UPDATE tbl_wh_barang SET
        stok_sby  ='".$this->db->escape_str((string) $data['stok'])."',
        lok_sby  ='".$this->db->escape_str((string) $data['lokasi'])."'
        WHERE id_part='".$this->db->escape_str((string) $data['id_part'])."'";
        }
		$this->db->query($sql);

		return $this->db->affected_rows();
    }

    function get_sparepart($id)
    {
        $this->db->where('id_part', $id);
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
        $sql = "DELETE FROM tbl_wh_barang WHERE id_part='".$this->db->escape_str((string) $id)."'";

		$this->db->query($sql);

		return $this->db->affected_rows();
    }
}

/* End of file Mod_pegawai.php */