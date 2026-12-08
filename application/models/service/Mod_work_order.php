<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mod_work_order extends CI_Model
{
    var $table = 'tbl_after_sales';
    var $column_search = array('wo_no', 'sa_name', 'customer_name', 'customer_complain', 'vin', 'no_pol', 'type', 'storing', 'date_open_wo', 'clockin', 'date_close_wo', 'clockout', 'status', 'work_order', 'free_service', 'pembuat');
    var $column_order = array('null', 'wo_no', 'sa_name', 'customer_name', 'customer_complain', 'vin', 'no_pol', 'type', 'storing', 'date_open_wo', 'clockin', 'date_close_wo', 'clockout', 'status', 'work_order', 'free_service', 'pembuat');
    var $order = array('id' => 'asc'); // default order 

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }
    private function _get_datatables_query($term = '')
    {

        $this->db->select('id,wo_no,sa_name,customer,customer_name,customer_complain,vin,no_pol,type,storing,date_open_wo,clockin,date_close_wo,clockout,status,work_order,free_service,pembuat');
        $this->db->from('tbl_after_sales');

$this->db->group_start(); // Buka kurung utama

    $this->db->group_start(); // (service_only = Y dan status != F)
        $this->db->where('service_only', 'Y');
        $this->db->where('status !=', 'F');
    $this->db->group_end();

    $this->db->or_group_start(); // ATAU (service_only = N dan status != F)
        $this->db->where('service_only', 'N');
        $this->db->where('status !=', 'F');
    $this->db->group_end();

$this->db->group_end(); // Tutup kurung utama
        //$this->db->where('pre_order <>', 'empty');
        //$this->db->where('free_service', 'Y');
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

        $this->db->from('tbl_after_sales');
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
        $this->db->where('tbl_wh_barang.id_part=', $id);
        $data = $this->db->get();
        return $data->result();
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
    function select_sa($id)
    {
        $this->db->select('*');
        $this->db->from('tbl_after_sales');
        $this->db->where('wo_no', $id);

        $data = $this->db->get();

        return $data->result();
    }
    function select_mekanik($nip)
    {
        $this->db->select('nip, nama_depan, nama_belakang');
        $this->db->from('tbl_hrd_pegawai');
        //$this->db->where('nip', $nip);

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
    function select_operation_detail($wo_no)
    {
        $this->db->select('*');
        $this->db->from('tbl_after_sales_detail_wo');
        $this->db->where('wo_no', $wo_no);


        $data = $this->db->get();

        return $data->result();
    }
    function select_labor_detail($idL)
    {
        $this->db->select('*');
        $this->db->from('tbl_af_detail_estimasi_penawaran');
        $this->db->where('spk', $idL);

        $data = $this->db->get();

        return $data->result();
    }
    function select_labor_mechanic($idX)
    {
        $this->db->select('*');
        $this->db->from('tbl_after_sales_labor');
        $this->db->where('spk', $idX);

        $data = $this->db->get();

        return $data->result();
    }
    function select_work_order($wo_no)
    {
        $this->db->select('*');
        $this->db->from('tbl_after_sales_work_order');
        $this->db->where('wo_no', $wo_no);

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
    function insertOperation($wo_no, $operation, $hours, $type_of_work, $price)
    {
        $kd = 'SPK';
        $tgl_keluar = date("y-m-d");
        $date = date("ym");
        $ci_kons = get_instance();
        $query = "SELECT max(spk) AS maxKode FROM tbl_af_detail_estimasi_penawaran WHERE spk LIKE '%$date%'";
        $hasil = $ci_kons->db->query($query)->row_array();
        $noOrder = $hasil['maxKode'];
        $noUrut = (int)substr((string) $noOrder, 7, 4);
        $noUrut++;
        $tahun = substr($date, 0, 2);
        $bulan = substr($date, 2, 2);

        $id_keluar  = $tahun . $bulan . sprintf("%04s", $noUrut);
        $kode_keluar  = $kd . $tahun . $bulan . sprintf("%04s", $noUrut);

        $harga_baru = str_replace(",", "", $price);
        $grand_total = round((float) str_replace(",", "", (string) $price) * (float) str_replace(",", ".", trim((string) $hours)));
        $sql = "INSERT INTO tbl_after_sales_detail_wo SET
        id_detail   ='',
        wo_no       ='" . $this->db->escape_str((string) $wo_no) . "',
        spk       ='" . $this->db->escape_str((string) $kode_keluar) . "',
        operation   ='" . $this->db->escape_str((string) $operation) . "',
        hours       ='" . $this->db->escape_str((string) $hours) . "',
        type_of_work  ='" . $this->db->escape_str((string) $type_of_work) . "',
        jumlah      ='" . $this->db->escape_str((string) $hours) . "',
        harga       ='" . $this->db->escape_str((string) $harga_baru) . "',
        total_harga   ='" . $this->db->escape_str((string) $grand_total) . "'";

        $sql2 = "INSERT INTO tbl_af_detail_estimasi_penawaran SET
            wo_no     ='" . $this->db->escape_str((string) $wo_no) . "',
            no_part     ='" . $this->db->escape_str((string) $operation) . "',
            nama_part   ='" . $this->db->escape_str((string) $type_of_work) . "',
            harga       ='" . $this->db->escape_str((string) $harga_baru) . "',
            harga_net   ='" . $this->db->escape_str((string) $harga_baru) . "',
            total_harga   ='" . $this->db->escape_str((string) $grand_total) . "',
            jumlah      ='" . $this->db->escape_str((string) $hours) . "',
            validasi_jenis = 'S',
            spk = '" . $this->db->escape_str((string) $kode_keluar) . "'";

        $this->db->query($sql);
        $this->db->query($sql2);

        return $this->db->affected_rows();
    }

    function insertLabor($wo_no, $spk, $nik, $nama)
    {
        $sql = "INSERT INTO tbl_after_sales_labor SET
        id_labor  ='',
        wo_no       ='" . $this->db->escape_str((string) $wo_no) . "',
        spk         ='" . $this->db->escape_str((string) $spk) . "',
        nik         ='" . $this->db->escape_str((string) $nik) . "',
        nama        ='" . $this->db->escape_str((string) $nama) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    function inputWorkOrder($data)
    {
        // v26: WO yang sudah aktif tidak dibuat dobel di tbl_after_sales_work_order
        if ($this->db->where('wo_no', (string) $data['wo_no'])->count_all_results('tbl_after_sales_work_order') > 0) {
            $this->db->where('wo_no', (string) $data['wo_no'])->update('tbl_after_sales', array('work_order' => (string) $data['wo_no']));
            return 1;
        }

        $sql = "INSERT INTO tbl_after_sales_work_order SET
        wo_no     ='" . $this->db->escape_str((string) $data['wo_no']) . "',
        wo_date   ='" . date('Y-m-d') . "',
        pembuat   ='" . $this->db->escape_str((string) $data['pembuat']) . "'";

        $this->db->query($sql);

        $sql2 = "UPDATE tbl_after_sales SET
        work_order     ='" . $this->db->escape_str((string) $data['wo_no']) . "',
        status     ='P' WHERE wo_no='" . $this->db->escape_str((string) $data['wo_no']) . "'";

        $this->db->query($sql2);

        return $this->db->affected_rows();
    }
    /* v26: hapus satu operasi berdasarkan SPK-nya di WO tsb (dulu: "id_detail = 'id|spk'" ikut menghapus
       baris part estimasi lain yang id-nya kebetulan sama) */
    function deleteOperation($id, $spk, $wo_no = '')
    {
        $spk = trim((string) $spk);
        if ($spk === '') {
            $this->db->where('id_detail', (int) $id)->where('(spk IS NULL OR spk = \'\')', null, false)->delete('tbl_after_sales_detail_wo');
            return $this->db->affected_rows();
        }
        $this->db->trans_start();
        $w = array('spk' => $spk); if ($wo_no !== '') $w['wo_no'] = $wo_no;
        $this->db->where($w)->delete('tbl_after_sales_detail_wo');
        $n = $this->db->affected_rows();
        $this->db->where($w)->delete('tbl_af_detail_estimasi_penawaran');
        $this->db->where($w)->delete('tbl_after_sales_labor');
        $this->db->trans_complete();
        return $n;
    }
    function deleteMechanic($id)
    {
        $this->db->where('id_labor', (int) $id)->delete('tbl_after_sales_labor');
        return $this->db->affected_rows();
    }

    /* ---------- v26: status kerja per operasi (jam desimal, 1,5 = 1 jam 30 menit) ---------- */
    public static function jam_desimal($v)
    {
        return (float) str_replace(',', '.', trim((string) $v));
    }
    private function detail_wo($id_detail)
    {
        return $this->db->get_where('tbl_after_sales_detail_wo', array('id_detail' => (int) $id_detail))->row();
    }
    private function segmen($r)
    {
        // lama segmen berjalan (sejak Start terakhir) dalam jam
        if ( ! $r || $r->status !== 'R' || empty($r->start_date) || substr((string) $r->start_date, 0, 4) === '0000') return 0.0;
        $d = time() - strtotime($r->start_date);
        return $d > 0 ? $d / 3600 : 0.0;
    }
    function start_work($id_detail, $no_work_order = null)
    {
        $r = $this->detail_wo($id_detail);
        if ( ! $r || $r->status === 'R' || $r->status === 'F') return 0;
        $this->db->where('id_detail', (int) $id_detail)->update('tbl_after_sales_detail_wo', array('start_date' => date('Y-m-d H:i:s'), 'status' => 'R'));
        return $this->db->affected_rows();
    }
    function pause_work($id_detail, $no_work_order = null, $total = null)
    {
        $r = $this->detail_wo($id_detail);
        if ( ! $r || $r->status !== 'R') return 0;
        $jeda = round(self::jam_desimal($r->total_pause) + $this->segmen($r), 2);
        $this->db->where('id_detail', (int) $id_detail)->update('tbl_after_sales_detail_wo', array('total_pause' => $jeda, 'status' => 'P'));
        return $this->db->affected_rows();
    }
    function end_work($id_detail, $no_work_order = null, $wo_no = null, $total = null)
    {
        // Complete satu operasi. WO TIDAK ikut ditutup (dulu operasi pertama yang selesai langsung menutup WO);
        // WO ditutup lewat tombol "Selesaikan WO".
        $r = $this->detail_wo($id_detail);
        if ( ! $r || $r->status === 'F') return 0;
        $jam = round(self::jam_desimal($r->total_pause) + $this->segmen($r), 2);
        $this->db->where('id_detail', (int) $id_detail)->update('tbl_after_sales_detail_wo', array('end_date' => date('Y-m-d H:i:s'), 'total_time' => $jam, 'status' => 'F'));
        return $this->db->affected_rows();
    }
    function finish_work($wo_no)
    {
        // dulu: UPDATE ... WHERE status != 'F' tanpa wo_no -> operasi semua WO lain ikut berstatus selesai
        $wo_no = (string) $wo_no;
        if ($wo_no === '') return 0;
        $this->db->trans_start();
        foreach ($this->db->where('wo_no', $wo_no)->where("(status IS NULL OR status <> 'F')", null, false)->get('tbl_after_sales_detail_wo')->result() as $r) {
            $jam = round(self::jam_desimal($r->total_pause) + $this->segmen($r), 2);
            $this->db->where('id_detail', $r->id_detail)->update('tbl_after_sales_detail_wo', array('end_date' => date('Y-m-d H:i:s'), 'total_time' => $jam, 'status' => 'F'));
        }
        $this->db->where('wo_no', $wo_no)->update('tbl_after_sales', array('date_close_wo' => date('Y-m-d'), 'clockout' => date('H:i:s'), 'status' => 'F'));
        $n = $this->db->affected_rows();
        $this->db->trans_complete();
        return $this->db->trans_status() ? max(1, $n) : 0;
    }

    /* ringkasan untuk tombol & badge */
    function progres($wo_list)
    {
        $o = array();
        if ( ! $wo_list) return $o;
        $q = $this->db->select("wo_no, COUNT(*) n, SUM(status='F') f, SUM(status='R') r, SUM(status='P') p", false)
            ->where_in('wo_no', $wo_list)->group_by('wo_no')->get('tbl_after_sales_detail_wo')->result();
        foreach ($q as $r) $o[$r->wo_no] = $r;
        return $o;
    }
    function mekanik_per_spk($wo_no)
    {
        $o = array();
        foreach ($this->db->select('spk, nama')->where('wo_no', (string) $wo_no)->order_by('id_labor')->get('tbl_after_sales_labor')->result() as $m) $o[$m->spk][] = trim(str_replace(array('&nbsp;', "\xC2\xA0"), ' ', (string) $m->nama));
        return $o;
    }
}

/* End of file Mod_work_order.php */
