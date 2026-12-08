<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mod_part_keluar extends CI_Model
{
    var $table = 'tbl_wh_barang';
    var $column_search = array('a.no_part','a.nama_part','a.satuan');
    var $column_order = array('a.no_part','a.nama_part','a.satuan');
    var $order = array('id_part' => 'asc'); // default order 

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }
    private function _get_datatables_query($term = '')
    {

        $this->db->select('a.*,b.kategori,e.kelompok');
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        //$this->db->join('tbl_wh_satuan as c','c.id_satuan=a.satuan', 'left');
        //$this->db->join('tbl_wh_type_mesin as d','d.id_type=a.type','left');
        $this->db->join('tbl_wh_kelompok as e','e.id_kelompok=a.kelompok','left');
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
    function get_part($id)
    {
        $this->db->select('a.*,b.kategori,c.satuan,d.type AS type_mesin,e.kelompok,f.nama_sup');
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        $this->db->join('tbl_wh_satuan as c', 'c.id_satuan=a.satuan', 'left');
        $this->db->join('tbl_wh_type_mesin as d', 'd.id_type=a.type', 'left');
        $this->db->join('tbl_wh_kelompok as e', 'e.id_kelompok=a.kelompok', 'left');
        $this->db->join('tbl_wh_supplier as f', 'f.id_supplier=a.supplier', 'left');
        $this->db->where('a.id_barang', $id);
        return $this->db->get()->row();
    }
    public function select_supplier()
    {
        $sql = " SELECT * FROM tbl_wh_supplier";

        $data = $this->db->query($sql);

        return $data->result();
    }
    /** nomor transaksi unik untuk satu halaman input (dipakai sebagai id_keluar) */
    public function id_baru()
    {
        do {
            $id = 'TOP-' . date('ymdHis') . mt_rand(100, 999);
        } while ($this->db->where('id_keluar', $id)->count_all_results('tbl_wh_detail_part_keluar') > 0);
        return $id;
    }

    /** kode urut yymm0001 (kolom kode_keluar) */
    public function kode_baru($tgl)
    {
        $ym = date('ym', strtotime($tgl) ?: time());
        $r = $this->db->query("SELECT MAX(CAST(SUBSTRING(kode_keluar, 5) AS UNSIGNED)) AS n FROM tbl_wh_part_keluar WHERE kode_keluar LIKE " . $this->db->escape($ym . '%') . " AND kode_keluar REGEXP '^[0-9]+$'")->row();
        return $ym . sprintf('%04d', ((int) ($r ? $r->n : 0)) + 1);
    }

    public function sudah_disimpan($id_keluar)
    {
        return $this->db->where('id_keluar', $id_keluar)->count_all_results('tbl_wh_part_keluar') > 0;
    }

    public function detail_raw($id_keluar)
    {
        return $this->db->order_by('id', 'ASC')->get_where('tbl_wh_detail_part_keluar', array('id_keluar' => $id_keluar))->result();
    }

    /** tambah part ke transaksi; true atau pesan error */
    public function insert_part($id_keluar, $no_part, $tgl, $qty = 0, $harga = null, $ket = '')
    {
        $this->load->library('gudang');
        $b = $this->gudang->barang($no_part);
        if ( ! $b) return 'Part ' . $no_part . ' tidak ada di master barang.';
        $ada = $this->db->where('id_keluar', $id_keluar)->where('no_part', $b->no_part)->count_all_results('tbl_wh_detail_part_keluar');
        if ($ada) return 'Part ' . $b->no_part . ' sudah ada di daftar. Ubah qty-nya saja.';
        $hj = $this->gudang->harga_jual($b);
        $tgl = Gudang::tgl_db($tgl) ?: date('Y-m-d');
        $this->db->insert('tbl_wh_detail_part_keluar', array(
            'id_keluar'  => $id_keluar,
            'id_barang'  => (string) $b->id_part,
            'no_part'    => $b->no_part,
            'nama_part'  => $b->nama_part,
            'status_po'  => 'N',
            'no_po'      => '',
            'tgl_keluar' => $tgl,
            'jumlah'     => (float) $qty,
            'satuan'     => $b->satuan,
            'lokasi'     => $this->session->userdata('lokasi'),
            'user'       => (string) $this->session->userdata('full_name'),
            'hrg_part'   => $harga === null ? $hj['harga'] : round((float) $harga),
            'total_harga'=> 0,
            'stok_akhir' => $hj['stok'],
            'ket_part'   => (string) $ket,
        ));
        return true;
    }

    /** salin part dari estimasi penawaran ke transaksi keluar; array json untuk view */
    public function ambil_penawaran($id_keluar, $id_pen, $tgl)
    {
        $h = $this->db->select('e.*, c.nama_cus, c.alamat, c.kota, c.no_tlp, c.tlp_person', false)
            ->from('tbl_wh_estimasi_penawaran e')->join('tbl_customer c', 'c.kode_cus = e.id_customer', 'left')
            ->where('e.id_estimasi_penawaran', $id_pen)->get()->row();
        if ( ! $h) return array('status' => false, 'pesan' => 'Penawaran tidak ditemukan.');
        $rows = $this->db->order_by('id_detail', 'ASC')->get_where('tbl_wh_detail_estimasi_penawaran', array('id_estimasi_penawaran' => $id_pen))->result();
        if ( ! $rows) return array('status' => false, 'pesan' => 'Penawaran ini belum punya part.');
        $this->db->where('id_keluar', $id_keluar)->delete('tbl_wh_detail_part_keluar');
        $gagal = array();
        foreach ($rows as $r) {
            $harga = (float) $r->harga_net > 0 ? $r->harga_net : $r->harga;
            $x = $this->insert_part($id_keluar, $r->no_part, $tgl, (float) $r->jumlah, $harga);
            if ($x !== true) $gagal[] = $x;
        }
        return array('status' => true, 'pesan' => $gagal ? implode("\n", $gagal) : '',
            'id_penawaran' => $h->id_estimasi_penawaran, 'no_penawaran' => $h->kode_estimasi_penawaran,
            'kode_pesan' => $h->kode_pesan, 'nama_cus' => (string) $h->nama_cus,
            'alamat' => trim((string) $h->alamat), 'kota' => (string) $h->kota,
            'telp' => (string) ($h->no_tlp ?: $h->tlp_person), 'no_do' => (string) $h->no_do);
    }

    function update_harga($id, $hrg_part)
    {
        $this->db->where('id', (int) $id)->update('tbl_wh_detail_part_keluar', array('hrg_part' => round((float) $hrg_part)));
        return $this->db->affected_rows();
    }
    function update_jml($id, $jumlah)
    {
        $this->db->where('id', (int) $id)->update('tbl_wh_detail_part_keluar', array('jumlah' => (float) $jumlah));
        return $this->db->affected_rows();
    }
    public function insertGlobal_divisi($kode_keluar, $data,$no_part,$nama_part,$qty_keluar,$stok,$stok_a,$stok_p,$id_div,$nama_div)
    {
        $date = $data['tgl_keluar'];
        $tgl1 = explode('-', $date);
        $tgl_keluar = $tgl1[2] . "-" . $tgl1[1] . "-" . $tgl1[0] . "";
        $status_barang = $data['status_part'];
        $id_keluar = $data['id_keluar'];
        if($status_barang=="PPU"){
        $data1 = array();
        foreach($no_part as $key=>$value){
            $total = $stok[$key] - $qty_keluar[$key];
            $total_a= $stok_a[$key] - $qty_keluar[$key];
            $data1[]  = array(
            'no_part'=>$no_part[$key],  // Ambil dan set data telepon sesuai index array dari $index
            'stok'=>$total,
            'stok_a'=>$total_a
        );
    }}
    if($status_barang=="MPU"){
        $data1 = array();
        foreach($no_part as $key=>$value){
            $total = $stok[$key] - $qty_keluar[$key];
            $total_p= $stok_p[$key] -
            
            $qty_keluar[$key];
            $data1[]  = array(
            'no_part'=>$no_part[$key],  // Ambil dan set data telepon sesuai index array dari $index
            'stok'=>$total,
            'stok_p'=>$total_p
        );
    }}
        $this->db->update_batch('tbl_wh_barang', $data1,'no_part');

        $sql_update = "UPDATE tbl_wh_detail_part_keluar SET status_part ='".$this->db->escape_str((string) $status_barang)."',tgl_keluar='".$this->db->escape_str((string) $tgl_keluar)."', divisi='".$this->db->escape_str((string) $id_div)."',nama_divisi='".$this->db->escape_str((string) $nama_div)."' WHERE id_keluar ='".$this->db->escape_str((string) $id_keluar)."'"; 
        $this->db->query($sql_update);
		return $this->db->affected_rows();
    }
    public function deletepartDetail($id)
    {
        // hanya baris yang transaksinya belum disimpan (stok belum berkurang) yang boleh dihapus
        $sql = "DELETE d FROM tbl_wh_detail_part_keluar d LEFT JOIN tbl_wh_part_keluar h ON h.id_keluar = d.id_keluar
                WHERE d.id='" . $this->db->escape_str((string) $id) . "' AND h.id_keluar IS NULL";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    
    public function select_kategori()
    {
        $sql = " SELECT * FROM tbl_wh_kategori";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function get_kota()
    {
        $sql = " SELECT * FROM tbl_kota";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function select_detail($id)
    {

        $this->db->select('a.*', FALSE);
        $this->db->select('b.*', FALSE);
        $this->db->from('tbl_wh_detail_part_keluar as a');
        $this->db->join('tbl_wh_barang as b','b.no_part=a.no_part','left');
        //$this->db->join('tbl_wh_satuan as c','c.id_satuan=b.satuan', 'left');
        $this->db->where('a.id_keluar', $id);
        $this->db->order_by('a.id', 'asc');
        $query_result = $this->db->get();
        return $data = $query_result->result();
    }
    function select_by_id($id)
    {
        $this->db->select('*', FALSE);
        $this->db->from('tbl_wh_part_keluar');
        $this->db->where('id_keluar', $id);
        $query_result = $this->db->get();
        return $data = $query_result->result();
    }
    function select_detail_cetak($id)
    {
        $this->db->select('a.*,b.*,c.satuan as nama_satuan', FALSE);
        $this->db->from('tbl_wh_detail_part_keluar as a');
        $this->db->join('tbl_wh_barang as b','b.no_part=a.no_part','left');
        $this->db->join('tbl_wh_satuan as c','c.id_satuan=b.satuan', 'left');
        $this->db->where('a.id_keluar', $id);
        $this->db->order_by('a.id', 'ASC');

        $query_result = $this->db->get();
        return $data = $query_result->result();
    }
}
