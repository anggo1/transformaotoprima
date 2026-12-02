<?php
defined('BASEPATH') or exit('No direct script access allowed');

class EstimasiPenawaran extends MY_Controller
{

	function __construct()
	{
		parent::__construct();
		$this->load->model(array('Mod_estimasi_penawaran'));
        $this->load->model(array('Mod_userlevel'));
		$this->load->helper('tgl_indo_helper');
	}

	public function index()
	{
		$data['page'] 		= "Estimasi Penawaran";
		$data['judul'] 		= "Estimasi";
		$this->load->helper('url');
		$data['dataCustomer'] = $this->Mod_estimasi_penawaran->select_customer();
        echo show_my_modal('warehouse/modals/modal_keterangan_estimasi', 'tambah-keterangan', $data);
		$this->template->load('layoutbackend', 'warehouse/estimasi_penawaran', $data);
	}
public function showPart()
    {
		$sup = $_GET['sup'];
        $data['dataDetail'] = $this->Mod_estimasi_penawaran->select_part($sup);
        $this->load->view('warehouse/data_part_with_supplier', $data);
    }
	public function ajax_list()
	{
		ini_set('memory_limit', '512M');
		set_time_limit(3600);
        $idlokasi = $this->session->userdata['lokasi'];
        $idlevel = $this->session->userdata['id_level'];
		$list = $this->Mod_estimasi_penawaran->get_datatables();
		$data = array();
		$no = $_POST['start'];
		foreach ($list as $p) {
			$no++;
			$row = array();
			$row[] = "$no";
			$row[] = $p->no_part;
               $row[] = $p->nama_part;
                $row[] = $p->satuan;
                 if (($idlevel !='12') && $idlokasi =='Cibitung'){
                    $row[] = $p->stok_cbt;
                    //$row[] = $p->lok_cbt;
                    $row[] = nf($p->hrg_net_cbt);
                }elseif (($idlevel !='12') && $idlokasi=='Jakarta'){
                        $row[] = $p->stok_jkt;
                        //$row[] = $p->lok_jkt;
                    $row[] = nf($p->hrg_net_jkt);
                }elseif (($idlevel !='1' or $idlevel !='12') && $idlokasi=='Surabaya'){
                            $row[] = $p->stok_sby;
                            //$row[] = $p->lok_sby;
                    		$row[] = nf($p->hrg_net_sby);
							}
			$data[] = $row;
		}

		$output = array(
			"draw" => $_POST['draw'],
			"recordsTotal" => $this->Mod_estimasi_penawaran->count_all(),
			"recordsFiltered" => $this->Mod_estimasi_penawaran->count_filtered(),
			"data" => $data,
		);
		//output to json format
		echo json_encode($output);
	}
	public function cariKode($id)
	{
		$data = $this->Mod_estimasi_penawaran->get_part($id);
		echo json_encode($data);
	}
	public function prosesDetailPo()
	{
		
		$data 	= $this->input->post();
		$data['dataPo'] = $this->Mod_estimasi_penawaran->insertDetailPo($data);
		
		echo json_encode($data);
	}
	/* ================= diskon customer / group part (v7) ================= */
	public function infoDiskon()
	{
		$this->load->library('diskon');
		$kode = (string) $this->input->post('id_customer');
		$c = $kode !== '' ? $this->db->get_where('tbl_wh_customer', array('kode_cus' => $kode))->row() : null;
		$i = $kode !== '' ? $this->diskon->info($kode, $c ? $c->nama_cus : '') : array('cus_jasa' => 0, 'cus_part' => 0, 'cus_ada' => false, 'cus_periode' => '', 'grp_aktif' => $this->diskon->info('', '')['grp_aktif']);
		if ($i['cus_part'] <= 0) $i['cus_ada'] = false; // penjualan gudang hanya part
		$i['status'] = true;
		$this->json($i);
	}

	public function terapkanDiskon()
	{
		$this->load->library('diskon');
		$id = (string) $this->input->post('id_estimasi_penawaran');
		if ($id === '') $this->json(array('status' => false, 'pesan' => 'Nomor estimasi kosong.'));
		$n = $this->diskon->terapkan_gudang($id, (string) $this->input->post('id_customer'), $this->input->post('disc_cus') === 'Y', $this->input->post('disc_grp') === 'Y');
		$this->json(array('status' => true, 'pesan' => 'Diskon diterapkan pada ' . $n . ' item.'));
	}

	public function updateDiskon()
	{
        $id = $_POST['id'];
        $diskon = $_POST['diskon'];
        $hrg_part = $_POST['hrg_part'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->update_detailDiskon($id,$diskon,$hrg_part);
		//$this->load->view('body_repair/detail_estimasi', $data);
	}
	public function updateDetailPo()
	{
        $id = $_POST['id'];
        $jml_part = $_POST['jml_part'];
        $hrg_part = $_POST['hrg_part'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->update_detailPo($id,$jml_part,$hrg_part);
		//$this->load->view('body_repair/detail_estimasi', $data);
	}
	public function updateRemark()
	{
        $id = $_POST['id'];
        $remark = $_POST['remark'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->update_remark($id,$remark);
	}
	public function tambahKeterangan()
	{
        $id = $_POST['id'];
        $remark = $_POST['keterangan'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->insertRemark($id,$remark);
	}
	public function tambahNote()
	{
        $id = $_POST['id'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->insertNote($id);
	}
	public function prosesPo()
	{
		
		$sekarang= date("Y-m");
		$this->form_validation->set_rules('tgl_estimasi_penawaran', 'Tanggal Order', 'trim|required');
		$data 	= $this->input->post();
		if ($this->form_validation->run() == TRUE) {
			$result = $this->input->post();
			$kode_po = $data['id_estimasi_penawaran'];
			$date2 = $data['tgl_estimasi_penawaran'];
			
			$bea=$data['bea_kirim'];
			$bea_kirim =str_replace(",","", $bea);

			$tgl2 = explode('-', $date2);
			$tgl_po_fix = $tgl2[2] . "-" . $tgl2[1] . "-" . $tgl2[0] . "";

			$data = array(
				'id_estimasi_penawaran'  	=> $kode_po,
				'kode_estimasi_penawaran'   => $data['no_ref'],
				'tgl_estimasi_penawaran'  	=> $tgl_po_fix,
				'id_customer'	=> $data['id_customer'],
				'no_reg'	=> $data['no_reg'],
				'no_vin' => $data['no_vin'],
				'sales_design' => $data['sales_design'],
				'date_received' => $data['date_received'],
				'millage' => $data['millage'],
				'engine_no' => $data['engine_no'],
				'acc_no' => $data['acc_no'],
				'received_by' => $data['received_by'],
				'routing_no' => $data['routing_no'],
				'last_km' => $data['last_km'],
				'date_of_regis' => $data['date_of_regis'],
				'ppn' => $data['ppn'],
				'bea_kirim' => $bea_kirim,
				'user'   	=> $data['user'],
				'status_po'	=> 'N'
			);
			if ($this->db->field_exists('disc_cus', 'tbl_wh_estimasi_penawaran')) {
				$data['disc_cus'] = $this->input->post('disc_cus') === 'Y' ? 'Y' : 'N';
				$data['disc_grp'] = $this->input->post('disc_grp') === 'Y' ? 'Y' : 'N';
			}
				$data['dataPo'] = $this->db->insert('tbl_wh_estimasi_penawaran', $data);
				$data 	= $this->input->post();
				
			if ($result > 0) {
				$out['dataRef'] = $data['no_ref'];
				$out['dataPo'] = $kode_po;
				$out['status'] = '';
				$out['msg'] = show_ok_msg('Data  ditambahkan!', '20px');
			} else {
				$out['status'] = '';
				$out['msg'] = show_del_msg('Filed !', '20px');
			}
		} else {
			$out['status'] = 'form';
			$out['msg'] = show_err_msg(validation_errors());
		}
		echo json_encode($out);
	}
	public function tampilDetail()
	{
		$id 				= $_POST['id_estimasi_penawaran'];
		$data['dataDetail'] = $this->Mod_estimasi_penawaran->select_detail($id);
		$this->load->view('warehouse/detail_estimasi_penawaran', $data);
	}
	public function tampilKeterangan()
	{
		$id 				= $_POST['id_estimasi_penawaran'];
		$data['dataKet'] = $this->Mod_estimasi_penawaran->select_keterangan($id);
		$this->load->view('warehouse/data_keterangan_estimasi', $data);
	}
	public function view()
    {
            $id = $this->input->post('id');
            $table = $this->input->post('table');
            $data['table'] = $table;
            $data['data_field'] = $this->db->field_data($table);
            $data['dataDetail'] = $this->Mod_userlevel->view($id)->result_array();
            $this->load->view('warehouse/detail_estimasi_penawaran', $data);
        
    }
	public function tampilDetailCache()
	{
		$id 				= $_GET['id_estimasi_penawaran'];
		$data['dataDetail'] = $this->Mod_estimasi_penawaran->select_detail($id);
		$this->load->view('warehouse/detail_estimasi_penawaran_cache', $data);
	}
	public function deleteDetail()
	{
		$id = $_POST['id'];
		$result = $this->Mod_estimasi_penawaran->deleteDetail_po($id);
		if ($result > 0) {
			//$out['datakode']=$kodeBaru;
			$out['status'] = '';
			$out['msg'] = show_del_msg('Deleted', '10px');
		} else {
			$out['status'] = '';
			$out['msg'] = show_err_msg('Filed !', '10px');
		}
		echo json_encode($out);
	}
	
	public function deleteKeterangan()
	{
		$id = $_POST['id'];
		$result = $this->Mod_estimasi_penawaran->deleteKeterangan_po($id);
		if ($result > 0) {
			//$out['datakode']=$kodeBaru;
			$out['status'] = '';
			$out['msg'] = show_del_msg('Deleted', '10px');
		} else {
			$out['status'] = '';
			$out['msg'] = show_err_msg('Filed !', '10px');
		}
		echo json_encode($out);
	}
	public function cetak()
	{
		$id 				= $_POST['id'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->select_by_id($id);
		$data['detailPo'] = $this->Mod_estimasi_penawaran->select_detail($id);
		$data['detailKet'] = $this->Mod_estimasi_penawaran->select_keterangan($id);

		echo show_my_print('warehouse/modals/modal_cetak_estimasi_penawaran', 'cetak-po', $data, ' modal-xl');
	}
	public function cetak_int()
	{
		$id 				= $_POST['id'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->select_by_id($id);
		$data['detailPo'] = $this->Mod_estimasi_penawaran->select_detail($id);

		echo show_my_print('warehouse/modals/modal_cetak_estimasi_penawaran_internal', 'cetak-po-int', $data, ' modal-xl');
	}
}