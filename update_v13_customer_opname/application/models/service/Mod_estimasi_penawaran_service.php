<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mod_estimasi_penawaran_service extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library('diskon');
    }
    var $table = 'tbl_wh_barang';
    var $column_search = array('a.no_part', 'a.nama_part', 'a.satuan');
    var $column_order = array('null', 'a.no_part', 'a.nama_part', 'a.satuan');
    var $order = array('id_part' => 'desc'); // default order 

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
    //tabele work order
    var $table_estimasi = 'tbl_after_sales';
    var $column_search_estimasi = array('wo_no', 'sa_name', 'customer', 'customer_name', 'customer_complain', 'vin', 'no_pol', 'type', 'storing', 'date_open_wo', 'clockin', 'date_close_wo', 'clockout', 'status', 'work_order', 'pembuat');
    var $column_order_estimasi = array('null', 'wo_no', 'sa_name', 'customer', 'customer_name', 'customer_complain', 'vin', 'no_pol', 'type', 'storing', 'date_open_wo', 'clockin', 'date_close_wo', 'clockout', 'status', 'work_order', 'pembuat');
    var $order_estimasi = array('id' => 'asc'); // default order 

    private function _get_datatables_query_estimasi($term = '')
    {
        $this->db->select('id,wo_no,sa_name,customer,customer_name,customer_complain,vin,no_pol,type,storing,date_open_wo,clockin,date_close_wo,clockout,status,work_order,estimasi,pembuat');
        $this->db->from('tbl_after_sales');
        //$this->db->where('estimasi !=', 'Y');
        $this->db->where('status !=', 'F');
        $i = 0;

        foreach ($this->column_search_estimasi as $item) // loop column 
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

                if (count($this->column_search_estimasi) - 1 == $i) //last loop
                    $this->db->group_end(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            $this->db->order_by($this->column_order_estimasi[$_POST['order']['0']['column']], $_POST['order']['0']['dir']);
        } else if (isset($this->order_estimasi)) {
            $order = $this->order_estimasi;
            $this->db->order_by(key($order), $order[key($order)]);
        }
    }

    function get_datatables_estimasi()
    {
        $term = $_REQUEST['search']['value'];
        $this->_get_datatables_query_estimasi($term);
        if ($_POST['length'] != -1)
            $this->db->limit($_POST['length'], $_POST['start']);
        $query = $this->db->get();
        return $query->result();
    }

    function count_filtered_estimasi()
    {
        $term = $_REQUEST['search']['value'];
        $this->_get_datatables_query_estimasi($term);
        $query = $this->db->get();
        return $query->num_rows();
    }

    public function count_all_estimasi()
    {

        $this->db->from('tbl_after_sales');
        //$this->db->join('tbl_menu as b','a.id_menu=b.id_menu');
        return $this->db->count_all_results();
    }
    //end tabel work order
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
        $this->db->where('tbl_akses_submenu.id_level=', $idlevel);
        $this->db->where('tbl_akses_submenu.id_submenu=', $id_sub);
        $data = $this->db->get();
        return $data->result();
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
        $sql = " SELECT * FROM tbl_wh_supplier";

        $data = $this->db->query($sql);

        return $data->result();
    }
    function select_sa($id)
    {
        $this->db->select('*');
        $this->db->from('tbl_after_sales');
        $this->db->where('wo_no', $id);

        $data = $this->db->get();

        return $data->result();
    }
    function select_customer($kode_cus)
    {
        $this->db->select('*');
        $this->db->from('tbl_customer');
        $this->db->where('kode_cus', $kode_cus);

        $data = $this->db->get();

        return $data->result();
    }

    public function deleteDetail_po($id, $spk, $validasi_jenis)
    {
        if ($validasi_jenis == 'S') {
            $sql2 = "DELETE FROM tbl_after_sales_detail_wo WHERE spk='" . $this->db->escape_str((string) $spk) . "'";

            $this->db->query($sql2);

            $sql = "DELETE FROM tbl_af_detail_estimasi_penawaran WHERE id_detail='" . $this->db->escape_str((string) $id) . "' or spk='" . $this->db->escape_str((string) $spk) . "'";

            $this->db->query($sql);
        } else if ($validasi_jenis == 'P') {
            $sql2 = "DELETE FROM tbl_af_detail_estimasi_penawaran WHERE id_detail='" . $this->db->escape_str((string) $id) . "'";

            $this->db->query($sql2);
        }

        return $this->db->affected_rows();
    }
    public function deleteKeterangan_po($id)
    {
        $sql = "DELETE FROM tbl_af_detail_estimasi_penawaran_note WHERE id_detail_note='" . $this->db->escape_str((string) $id) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    public function insertNote($id)
    {
        $sql_detil = "INSERT INTO tbl_af_detail_estimasi_penawaran_note (wo_no,remark) 
        VALUES ('" . $this->db->escape_str((string) $id) . "','Masa berlaku 7 hari'), 
        ('" . $this->db->escape_str((string) $id) . "','Stock sewaktu-waktu dapat berubah sesuai kebijakan'),
        ('" . $this->db->escape_str((string) $id) . "','Harga dapat berubah sewaktu-waktu'),
        ('" . $this->db->escape_str((string) $id) . "','Standar LOCO : Panjaitan, Cibitung, Osowilangun'),
        ('" . $this->db->escape_str((string) $id) . "','Term of Payment Cash Before Delivery'),
        ('" . $this->db->escape_str((string) $id) . "','Harga Sudah Termasuk Diskon'),
        ('" . $this->db->escape_str((string) $id) . "','Barga Belum termasuk ongkos kirim'),
        ('" . $this->db->escape_str((string) $id) . "','Harga Belum termasuk jasa'),
        ('" . $this->db->escape_str((string) $id) . "','Semua sparepart yang kami tawarkan original Merced...'),
        ('" . $this->db->escape_str((string) $id) . "','Jika ada sparepart yang Tidak Ready maka Indent'),
        ('" . $this->db->escape_str((string) $id) . "','Pembayaran harap ditransfer atau Bilyet Giro atas ...')";
        $this->db->query($sql_detil);
        return $this->db->affected_rows();
    }
    public function insertDetailPo($kode_po, $kode_ref, $data)
    {

        $datenow = date("Y-m-d");
        $harga = $data['harga_baru'];
        $harga_baru = str_replace(",", "", $harga);
        $grand_total = $harga_baru * $data['jumlah'];

        $kd = 'SPK';
        $tgl_keluar = date("y-m-d");
        $date = date("ym");
        $ci_kons = get_instance();
        $query = "SELECT max(spk) AS maxKode FROM tbl_af_detail_estimasi_penawaran WHERE spk LIKE '%$date%'";
        $hasil = $ci_kons->db->query($query)->row_array();
        $noOrder = $hasil['maxKode'];
        $noUrut = (int)substr((string) $noOrder, 8, 4);
        $noUrut++;
        $tahun = substr($date, 0, 2);
        $bulan = substr($date, 2, 2);

        $id_keluar  = $tahun . $bulan . sprintf("%04s", $noUrut);
        $kode_keluar  = $kd . $tahun . $bulan . sprintf("%04s", $noUrut);

        $jenis = $data['jenis'];
        if ($jenis == 'S') {
            $spk = $kode_keluar;

            $sql2 = "INSERT INTO tbl_after_sales_detail_wo SET
        id_detail   ='',
        wo_no       ='" . $this->db->escape_str((string) $data['wo_no']) . "',
        spk       ='" . $this->db->escape_str((string) $kode_keluar) . "',
        operation   ='" . $this->db->escape_str((string) $data['no_part']) . "',
        hours       ='" . $this->db->escape_str((string) $data['jumlah']) . "',
        type_of_work  ='" . $this->db->escape_str((string) $data['nama_part']) . "',
        jumlah      ='" . $this->db->escape_str((string) $data['jumlah']) . "',
        harga       ='" . $this->db->escape_str((string) $harga_baru) . "',
        total_harga   ='" . $this->db->escape_str((string) $grand_total) . "'";

            $this->db->query($sql2);
        } else {
            $spk = '';
        }

        $sql = "INSERT INTO tbl_af_detail_estimasi_penawaran SET
            wo_no     ='" . $this->db->escape_str((string) $data['wo_no']) . "',
            id_estimasi_penawaran   ='" . $this->db->escape_str((string) $kode_po) . "',
            kode_estimasi_penawaran   ='" . $this->db->escape_str((string) $kode_ref) . "',
            no_part     ='" . $this->db->escape_str((string) $data['no_part']) . "',
            nama_part   ='" . $this->db->escape_str((string) $data['nama_part']) . "',
            satuan      ='" . $this->db->escape_str((string) $data['satuan']) . "',
            harga       ='" . $this->db->escape_str((string) $harga_baru) . "',
            harga_net   ='" . $this->db->escape_str((string) $harga_baru) . "',
            total_harga   ='" . $this->db->escape_str((string) $grand_total) . "',
            jumlah      ='" . $this->db->escape_str((string) $data['jumlah']) . "',
            stok_akhir  ='" . $this->db->escape_str((string) $data['stok']) . "',
            validasi_jenis = '" . $this->db->escape_str((string) $data['jenis']) . "',
            spk = '" . $this->db->escape_str((string) $spk) . "'";

        $this->db->query($sql);
        return $this->db->affected_rows();
    }
    function update_detailDiskon($id, $diskon, $hrg_part)
    {
        // "10" / "10%" = persen, "Rp 50.000" / > 100 = nominal per unit (lihat Diskon::parse)
        $this->load->library('diskon');
        if ($this->diskon->simpan_manual('tbl_af_detail_estimasi_penawaran', $id, strip_tags((string) $diskon)) === false) return 0;
        $r = $this->db->select('wo_no')->get_where('tbl_af_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
        $n = $this->sinkron_baris($id);
        if ($r) $this->diskon->refresh_total_service($r->wo_no);
        return $n;
    }
    function update_detailHarga($id, $hrg_part)
    {
        $net = round((float) preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) $hrg_part)));
        $r = $this->db->get_where('tbl_af_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 0;
        $pct = (float) $r->harga > 0 && $net < (float) $r->harga ? round(100 * (1 - $net / (float) $r->harga), 2) : 0;
        $set = array('harga_net' => $net, 'diskon' => $pct > 0 ? Diskon::pct($pct) : '', 'diskon_sumber' => 'MANUAL');
        if ($this->db->field_exists('diskon_tipe', 'tbl_af_detail_estimasi_penawaran')) { $set['diskon_tipe'] = 'N'; $set['diskon_nilai'] = max(0, (float) $r->harga - $net); }
        $this->db->where('id_detail', (int) $id)->update('tbl_af_detail_estimasi_penawaran', $set);
        return $this->sinkron_baris($id);
    }
    function update_detailPo($id, $jml_part, $hrg_part, $total)
    {
        $jml = (float) str_replace(array(' ', ','), array('', '.'), strip_tags((string) $jml_part));
        $this->db->where('id_detail', (int) $id)->update('tbl_af_detail_estimasi_penawaran', array('jumlah' => $jml, 'sisa' => $jml));
        return $this->sinkron_baris($id);
    }

    /** total baris = harga net x qty; baris jasa (S) disalin ke detail WO (harga, jam, total) */
    public function sinkron_baris($id)
    {
        $r = $this->db->get_where('tbl_af_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 0;
        $qty = (float) $r->jumlah; $net = (float) $r->harga_net;
        $this->db->where('id_detail', $r->id_detail)->update('tbl_af_detail_estimasi_penawaran', array('total_harga' => round($net * $qty), 'total_diskon' => round(((float) $r->harga - $net) * $qty)));
        if ($r->validasi_jenis === 'S' && $r->spk !== '')
            $this->db->where('wo_no', $r->wo_no)->where('spk', $r->spk)->update('tbl_after_sales_detail_wo', array('harga' => $net, 'jumlah' => $qty, 'hours' => $qty, 'total_harga' => round($net * $qty)));
        return 1;
    }
    function update_remark($id, $remark)
    {
        $sql_update = "UPDATE tbl_af_detail_estimasi_penawaran SET remark ='".$this->db->escape_str((string) $remark)."' WHERE id_detail ='".$this->db->escape_str((string) $id)."'";
        $this->db->query($sql_update);
        return $this->db->affected_rows();
        //return $data->row();
    }
    function update_yes($id)
    {
        $this->db->update('tbl_after_sales', ['service_only' => 'Y'], ['wo_no' => $id]);
        return $this->db->affected_rows();
    }
    function update_no($id)
    {
        $this->db->update('tbl_after_sales', ['service_only' => 'N'], ['wo_no' => $id]);
        return $this->db->affected_rows();
    }
    function insertRemark($id, $remark)
    {
        $sql_update = "INSERT tbl_af_detail_estimasi_penawaran_note SET wo_no = '".$this->db->escape_str((string) $id)."', remark ='".$this->db->escape_str((string) $remark)."'";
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
        $sql = "INSERT INTO tbl_af_detail_estimasi_penawaran SET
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
        $sql = "SELECT * FROM tbl_af_estimasi_penawaran 
        LEFT JOIN (SELECT id_cus AS id_customer, kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person FROM tbl_customer) AS tbl_wh_customer ON tbl_wh_customer.kode_cus=tbl_af_estimasi_penawaran.id_customer
        WHERE wo_no ='".$this->db->escape_str((string) $id)."'";

        $data = $this->db->query($sql);
        return $data->result();
        //return $data->row();
    }

    public function select_detail($id)
    {
        $ci = get_instance();
        $query = "SELECT sum(total_harga) as total,b.ppn FROM tbl_af_detail_estimasi_penawaran as a 
                    LEFT JOIN tbl_af_estimasi_penawaran as b ON b.wo_no=a.wo_no
                    WHERE a.wo_no='".$this->db->escape_str((string) $id)."'";
        $d_data = $ci->db->query($query)->row_array();
        $total       = $d_data['total'];
        $ppn       = $d_data['ppn'];
        if (empty($ppn)) {
            $ppn = 0;
        }
        $total_ppn = $total * $ppn / 100;
        $grand_total = $total;
        $sql_update = "UPDATE tbl_af_estimasi_penawaran SET
        t_ppn       ='".$this->db->escape_str((string) $total_ppn)."',
        sub_total   ='".$this->db->escape_str((string) $total)."',
        grand_total ='".$this->db->escape_str((string) $grand_total)."'
        WHERE wo_no ='".$this->db->escape_str((string) $id)."'";

        $this->db->query($sql_update);

        $sql = "SELECT a.* 
        FROM tbl_af_detail_estimasi_penawaran AS a
        WHERE a.wo_no ='".$this->db->escape_str((string) $id)."' ORDER BY a.id_detail ASC";

        $data = $this->db->query($sql);
        return $data->result();
        //return $data->row();
    }
    public function select_keterangan($id)
    {
        $sql = "SELECT * FROM tbl_af_detail_estimasi_penawaran_note WHERE wo_no ='".$this->db->escape_str((string) $id)."' ORDER BY id_detail_note ASC";

        $data = $this->db->query($sql);
        return $data->result();
    }
    function updatePo($a, $b, $c, $d)
    {
        $sql = "UPDATE tbl_af_estimasi_penawaran SET
        t_ppn       ='".$this->db->escape_str((string) $a)."',
        sub_total   ='".$this->db->escape_str((string) $b)."',
        grand_total ='".$this->db->escape_str((string) $c)."'
        WHERE wo_no ='" . $this->db->escape_str((string) $data['wo_no']) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    function updateWo($wo_no)
    {
        $sql = "UPDATE tbl_after_sales SET
        estimasi       ='Y'
         WHERE wo_no ='" . $this->db->escape_str((string) $wo_no) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
}
